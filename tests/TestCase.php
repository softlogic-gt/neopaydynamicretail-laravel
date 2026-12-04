<?php

namespace SoftlogicGT\NeoPayDynamicRetail\Tests;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Orchestra\Testbench\TestCase as Orchestra;
use SoftlogicGT\NeoPayDynamicRetail\Facades\NeoPayPos;
use SoftlogicGT\NeoPayDynamicRetail\NeoPayDynamicRetailServiceProvider;

abstract class TestCase extends Orchestra
{
    protected const TEST_AUTH_URL = 'https://developer.visanet.com.gt/VNGAuthenticator/api/Membership/Authenticate';

    protected const TEST_POS_URL = 'https://developervisanet.com.gt:60800/NEO_POS_SOCKET/api/v1/pospayment/';

    protected function getPackageProviders($app): array
    {
        return [NeoPayDynamicRetailServiceProvider::class];
    }

    protected function getPackageAliases($app): array
    {
        return ['NeoPayPos' => NeoPayPos::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('neopay-dynamic-retail', [
            'membership_id' => 'MEM',
            'secret_key' => 'SECRET',
            'merchant_user' => 'user',
            'merchant_password' => 'pass',
            'terminal_id' => 'T1',
            'card_acq_id' => 'A1',
            'timeout' => 5,
            'test' => true,
        ]);
        $app['config']->set('cache.default', 'array');
    }

    protected function fake(string $responseCode = '00', array $extra = []): void
    {
        Http::preventStrayRequests();
        Http::fake([
            self::TEST_AUTH_URL => Http::response(['accessToken' => ['token' => 'JWT']]),
            self::TEST_POS_URL.'*' => Http::response($extra + [
                'responseCode' => $responseCode,
                'privateUse63' => ['alternateHostResponse22' => 'FONDOS INSUFICIENTES'],
            ]),
        ]);
    }

    protected function posRequests(): array
    {
        return collect(Http::recorded())
            ->map(fn ($pair) => $pair[0])
            ->filter(fn (Request $r) => str_starts_with($r->url(), self::TEST_POS_URL))
            ->values()
            ->all();
    }
}
