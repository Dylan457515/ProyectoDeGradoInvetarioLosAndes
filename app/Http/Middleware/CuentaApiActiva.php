<?php

namespace App\Http\Middleware;

use App\Services\AccesoUsuarios;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CuentaApiActiva
{
    public function handle(Request $request, Closure $next): Response
    {
        $usuario = $request->user();
        abort_unless(AccesoUsuarios::puedeAutenticarse($usuario, permitirDemoWeb: false)
            && AccesoUsuarios::correoAdmitido($usuario->email), 403);
        return $next($request);
    }
}
