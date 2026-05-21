<?php

return [
    'api_url' => env('OLX_API_URL', 'https://www.olx.ua/api/v1/offers'),
    'url_pattern' => env('OLX_URL_PATTERN', '^https?:\/\/(www\.)?olx\.ua\/d\/.+\.html$'),
    'user_agent' => env('OLX_USER_AGENT', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36'),
    'accept_language' => env('OLX_ACCEPT_LANGUAGE', 'uk-UA,uk;q=0.9'),
    'token_length' => (int) env('OLX_TOKEN_LENGTH', 64),

    'cleanup_days' => (int) env('OLX_CLEANUP_DAYS', 14),

    'price_check' => [
        'batch_limit' => (int) env('OLX_BATCH_LIMIT', 300),
        'delay_us' => (int) env('OLX_CHECK_DELAY_US', 500000),
    ],
];
