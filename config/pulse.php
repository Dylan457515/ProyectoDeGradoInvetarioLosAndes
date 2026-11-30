<?php

return [
    'enabled' => env('PULSE_ENABLED', env('APP_ENV') !== 'testing'),
    'path' => 'pulse',
    'middleware' => ['web', 'auth', 'can:ver-rendimiento', \App\Http\Middleware\ModuloDisponible::class, \Laravel\Pulse\Http\Middleware\Authorize::class],
];
