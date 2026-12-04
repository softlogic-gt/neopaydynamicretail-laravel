<?php

return [
    'membership_id' => env('NEOPAY_POS_MEMBERSHIP_ID'),
    'secret_key' => env('NEOPAY_POS_SECRET_KEY'),
    'merchant_user' => env('NEOPAY_POS_MERCHANT_USER'),
    'merchant_password' => env('NEOPAY_POS_MERCHANT_PASSWORD'),
    'terminal_id' => env('NEOPAY_POS_TERMINAL_ID'),
    'card_acq_id' => env('NEOPAY_POS_CARD_ACQ_ID'),
    'log_channel' => env('NEOPAY_POS_LOG_CHANNEL'),
    'test' => env('NEOPAY_POS_TEST', false),
    'timeout' => env('NEOPAY_POS_TIMEOUT', 30),
];
