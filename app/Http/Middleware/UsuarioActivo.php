<?php

namespace App\Http\Middleware;

use App\Models\Almacenes;
use App\Models\User;
use App\Services\AccesoUsuarios;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class UsuarioActivo
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->routeIs('login', 'login.store', 'two-factor.login', 'two-factor.login.store', 'google.iniciar', 'google.respuesta')) {
            $destino = $request->session()->get('url.intended', '');
            $ruta = trim((string) parse_url((string) $destino, PHP_URL_PATH), '/');
            if (preg_match('~^(admin/usuarios/(create|[0-9]+/edit)|user/confirm-password)$~D', $ruta)) {
                $request->session()->forget('url.intended');
            }
        }

        if ($request->routeIs('two-factor.login', 'two-factor.login.store') && $request->session()->has('login.id')) {
            $pendiente = User::find($request->session()->get('login.id'));
            if (!$pendiente || !AccesoUsuarios::puedeAutenticarse($pendiente)
                || (int) $pendiente->version_acceso !== $request->session()->get('control.reto_version')) {
                $request->session()->forget(['login.id', 'login.remember', 'control.reto_version']);
                return $request->expectsJson() ? response()->json(['message' => 'Inicia sesión de nuevo.'], 401) : redirect()->route('login');
            }
        }

        $usuario = $request->user();
        if (!$usuario) {
            return $next($request);
        }
        $version = (int) $usuario->version_acceso;
        $sesion = $request->session();
        if (!AccesoUsuarios::puedeAutenticarse($usuario) || $sesion->get('control.version_acceso', $version) !== $version) {
            Auth::guard('web')->logoutCurrentDevice();
            $sesion->invalidate();
            $sesion->regenerateToken();
            return redirect()->route('login');
        }
        $sesion->put('control.version_acceso', $version);

        if ($sesion->has('sucursal_activa_id') && ($usuario->limiteAlmacen() !== null
            || !Almacenes::activos()->whereKey($sesion->get('sucursal_activa_id'))->exists())) {
            $sesion->forget('sucursal_activa_id');
        }

        if (!AccesoUsuarios::correoAdmitido($usuario->email) && !$request->routeIs('logout', 'password.confirm', 'password.confirm.store')) {
            if (strtolower($usuario->email) === 'admin@control.example' && AccesoUsuarios::sitioDemoLocal($request)) {
                $request->attributes->set('control.acceso_local_demostracion', true);
                return $next($request);
            }

            $propia = $request->route('usuario');
            if (!$request->routeIs('admin.usuarios.edit', 'admin.usuarios.update') ||
                (string) ($propia instanceof User ? $propia->id : $propia) !== (string) $usuario->id) {
                if ($request->expectsJson()) {
                    return response()->json(['message' => 'Actualiza el correo de superadministración para continuar.'], 403);
                }
                return redirect()->route('admin.usuarios.edit', $usuario);
            }
        }

        return $next($request);
    }

}
