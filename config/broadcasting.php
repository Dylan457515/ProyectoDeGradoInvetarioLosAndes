<?php

return [
    'default' => env('BROADCAST_CONNECTION', 'null'),
    'connections' => [
        'null' => ['driver' => 'null'],
        'reverb' => [
            'driver' => 'reverb',
            'app_id' => 'control',
            'key' => 'control-inventario',
            'secret' => env('REVERB_APP_SECRET') ?: hash_hmac('sha256', 'control-reverb', (string) env('APP_KEY')),
            'options' => ['host' => 'reverb', 'port' => 8080, 'scheme' => 'http', 'useTLS' => false],
            'client_options' => ['connect_timeout' => 2, 'timeout' => 5],
        ],
    ],
];
