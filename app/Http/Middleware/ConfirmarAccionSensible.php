<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Auth\Middleware\RequirePassword;
use Illuminate\Http\Request;

class ConfirmarAccionSensible extends RequirePassword
{
    public function handle($request, Closure $next, $destino = null, $passwordTimeoutSeconds = null)
    {
        if ($this->vigente($request)) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Confirma tu contraseña para continuar.'], 423);
        }

        if ($destino === 'admin.configuracion.credenciales.index') {
            return redirect()->route('admin.configuracion.credenciales.confirmar');
        }

        $url = $this->destino($request, $destino);
        $request->session()->put([
            'url.intended' => $url,
            'control.confirmacion_sensible' => ['accion' => $destino, 'url' => $url],
        ]);
        return redirect()->route('password.confirm');
    }

    public function vigente(Request $request): bool
    {
        return ! $this->shouldConfirmPassword($request, 300);
    }

    private function destino(Request $request, ?string $destino): string
    {
        if ($destino === 'admin.usuarios.edit') {
            return route($destino, $request->route('usuario'));
        }
        if ($destino === 'admin.conteos.show') {
            return route($destino, $request->route('conteo'));
        }
        if ($destino === 'admin.reversiones.show') {
            return route($destino, ['tipo' => $request->route('tipo'), 'id' => $request->route('id')]);
        }
        return route($destino).($destino === 'admin.configuracion.index' ? '#seguridad' : '');
    }
}
