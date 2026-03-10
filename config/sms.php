<?php

return [
    'api_key_header' => env('SMS_API_KEY_HEADER', 'X-API-Key'),

    'history_default_per_page' => (int) env('SMS_HISTORY_PER_PAGE', 20),

    'providers' => [
        'fake' => \App\Services\Sms\Providers\FakeSmsProvider::class,
    ],
];
