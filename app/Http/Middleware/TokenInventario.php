<?php

namespace App\Http\Middleware;

use App\Services\EstadoIntegraciones;
use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

class TokenInventario
{
    public function __construct(private EstadoIntegraciones $estados) {}

    public function handle(Request $request, Closure $next, string $permiso): Response
    {
        $token = $request->user()->currentAccessToken();
        abort_unless($token instanceof PersonalAccessToken && $token->expires_at
            && !$token->expires_at->isPast() && in_array($permiso, $token->abilities, true), 403);

        $respuesta = $next($request);
        if ($respuesta->isSuccessful()) {
            $this->estados->registrar('inventario', true, 'La API completó una solicitud con un token autorizado.');
        }

        return $respuesta;
    }
}
