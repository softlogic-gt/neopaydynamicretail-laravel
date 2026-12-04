<?php

namespace SoftlogicGT\NeoPayDynamicRetail;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use SoftlogicGT\NeoPayDynamicRetail\Exceptions\PosConnectionException;
use SoftlogicGT\NeoPayDynamicRetail\Exceptions\PosException;

class PosClient
{
    private const TOKEN_KEY = 'neopay-dynamic-retail.token';

    private const TOKEN_TTL = 240;

    private const TEST_POS_URL = 'https://developervisanet.com.gt:60800/NEO_POS_SOCKET/api/v1/pospayment/';

    private const TEST_AUTH_URL = 'https://developer.visanet.com.gt/VNGAuthenticator/api/Membership/Authenticate';

    private const PRODUCTION_POS_URL = 'https://pending';

    private const PRODUCTION_AUTH_URL = 'https://pending';

    private PosLogger $logger;

    public function __construct(?PosLogger $logger = null)
    {
        $this->logger = $logger ?? new PosLogger;
    }

    public function post(string $endpoint, array $body): PosResponse
    {
        $body += [
            'merchant' => [
                'terminalId' => config('neopay-dynamic-retail.terminal_id'),
                'cardAcqId' => config('neopay-dynamic-retail.card_acq_id'),
            ],
        ];

        $response = $this->send($endpoint, $body);
        $code = $response['responseCode'] ?? null;

        if ($code !== '00') {
            $reason = $response['privateUse63']['alternateHostResponse22'] ?? "responseCode {$code}";
            throw new PosException($reason, $response);
        }

        return new PosResponse($response);
    }

    private function send(string $endpoint, array $body, bool $retry = true): array
    {
        $this->logger->request($endpoint, $body);

        try {
            $data = $this->http()->post($endpoint, $body)->throw()->json() ?? [];
            $this->logger->response($endpoint, $data);

            return $data;
        } catch (RequestException $e) {
            $this->logger->failure($endpoint, $e->response->status());

            if ($retry && $e->response->status() === 401) {
                Cache::forget(self::TOKEN_KEY);

                return $this->send($endpoint, $body, false);
            }

            throw new PosException($e->getMessage(), [], $e);
        } catch (ConnectionException $e) {
            $this->logger->failure($endpoint, null);

            throw new PosConnectionException($e->getMessage(), [], $e);
        }
    }

    private function http(): PendingRequest
    {
        $test = config('neopay-dynamic-retail.test');

        if (! is_bool($test)) {
            throw new PosException('neopay-dynamic-retail.test must be a boolean.');
        }

        $url = $test ? self::TEST_POS_URL : self::PRODUCTION_POS_URL;
        $authUrl = $test ? self::TEST_AUTH_URL : self::PRODUCTION_AUTH_URL;

        if ($url === 'https://pending' || $authUrl === 'https://pending') {
            throw new PosException('NeoPay Dynamic Retail production endpoints are unavailable.');
        }

        return Http::baseUrl($url)
            ->timeout(config('neopay-dynamic-retail.timeout'))
            ->acceptJson()
            ->withHeaders([
                'Authorization' => 'Bearer '.$this->token($authUrl),
                'merchantUser' => (string) config('neopay-dynamic-retail.merchant_user'),
                'merchantPasswd' => (string) config('neopay-dynamic-retail.merchant_password'),
            ]);
    }

    private function token(string $authUrl): string
    {
        return Cache::remember(self::TOKEN_KEY, self::TOKEN_TTL, function () use ($authUrl) {
            try {
                $token = Http::timeout(config('neopay-dynamic-retail.timeout'))
                    ->withHeaders([
                        'membershipId' => (string) config('neopay-dynamic-retail.membership_id'),
                        'secretKey' => (string) config('neopay-dynamic-retail.secret_key'),
                    ])
                    ->get($authUrl)
                    ->throw()
                    ->json('accessToken.token');
            } catch (RequestException $e) {
                $this->logger->failure('authenticate', $e->response->status());

                throw new PosException($e->getMessage(), [], $e);
            } catch (ConnectionException $e) {
                $this->logger->failure('authenticate', null);

                throw new PosConnectionException($e->getMessage(), [], $e);
            }

            return $token ?: throw new PosException('Authentication did not return a token.');
        });
    }
}
