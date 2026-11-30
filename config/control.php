<?php

return [
    'demo' => env('CONTROL_DEMO', false),
    'demo_password' => env('DEMO_PASSWORD'),
    'dominio_acceso' => env('CONTROL_DOMINIO_ACCESO', 'gmail.com'),
    'https_obligatorio' => env('CONTROL_HTTPS_OBLIGATORIO', false),
    'proxies_confiables' => array_values(array_filter(array_map('trim', explode(',', env('CONTROL_PROXIES_CONFIABLES', ''))))),
    'pronostico_ml' => env('CONTROL_PRONOSTICO_ML', false),
    'pronostico_hora' => env('CONTROL_PRONOSTICO_HORA', '03:00'),
    'captcha' => [
        'site' => env('CONTROL_CAPTCHA_SITE_KEY'),
        'secret' => env('CONTROL_CAPTCHA_SECRET_KEY'),
        'hostname' => env('CONTROL_CAPTCHA_HOSTNAME'),
        'desde_fallos' => env('CONTROL_CAPTCHA_DESDE_FALLOS', 1),
    ],
];
