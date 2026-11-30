<?php

$conexion = config('broadcasting.connections.reverb');
$origen = env('REVERB_ALLOWED_ORIGIN') ?: parse_url((string) env('APP_URL', 'http://localhost'), PHP_URL_HOST);

return [
    'default' => 'reverb',
    'servers' => [
        'reverb' => [
            'host' => '0.0.0.0', 'port' => 8080, 'path' => '', 'hostname' => null,
            'options' => ['tls' => []], 'max_request_size' => 10000,
            'scaling' => ['enabled' => false], 'pulse_ingest_interval' => 15, 'telescope_ingest_interval' => 15,
        ],
    ],
    'apps' => [
        'provider' => 'config',
        'apps' => [[
            'app_id' => $conexion['app_id'],
            'key' => $conexion['key'],
            'secret' => $conexion['secret'],
            'options' => $conexion['options'],
            'allowed_origins' => [(string) $origen],
            'ping_interval' => 60,
            'activity_timeout' => 30,
            'max_connections' => null,
            'max_message_size' => 10000,
            'max_channels_per_connection' => 8,
            'accept_client_events_from' => 'none',
            'rate_limiting' => ['enabled' => true, 'max_attempts' => 60, 'decay_seconds' => 60, 'terminate_on_limit' => false],
        ]],
    ],
];
