<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AccesoUsuarios
{
    public static function correoAdmitido(string $correo): bool
    {
        $dominio = config('control.dominio_acceso');
        return !$dominio || (filter_var($correo, FILTER_VALIDATE_EMAIL)
            && str_ends_with(strtolower($correo), '@'.strtolower($dominio)));
    }

    public static function validarCorreo(string $atributo, mixed $valor, callable $fallar): void
    {
        if (is_string($valor) && !self::correoAdmitido($valor)) {
            $fallar('Usa una dirección @'.config('control.dominio_acceso').'.');
        }
    }

    public static function puedeAutenticarse(User $usuario, bool $permitirDemoWeb = true): bool
    {
        return $usuario->activo && (!$usuario->demo_acceso || self::sitioDemoLocal(request())
            || ($permitirDemoWeb && $usuario->demo_acceso_web))
            && (self::correoAdmitido($usuario->email) || self::puedeMigrar($usuario));
    }

    public static function sitioDemoLocal(Request $request): bool
    {
        $locales = ['localhost', '127.0.0.1', '[::1]'];

        return app()->environment('local') && config('control.demo')
            && in_array(parse_url(config('app.url'), PHP_URL_HOST), $locales, true)
            && in_array($request->getHost(), $locales, true);
    }

    public static function puedeMigrar(User $usuario): bool
    {
        return $usuario->activo && $usuario->isSuperAdmin()
            && !User::where('rol', User::ROLE_SUPER_ADMIN)->where('activo', true)->pluck('email')
                ->contains(fn ($email) => self::correoAdmitido($email));
    }

    public function actualizar(User $usuario, ?string $sesion = null): void
    {
        if ($usuario->isDirty('email')) {
            $usuario->forceFill([
                'google_sub' => null, 'email_verified_at' => null, 'demo_acceso' => false, 'demo_acceso_web' => false,
            ]);
        }
        $revocar = $usuario->isDirty(['activo', 'rol', 'almacen_id', 'email', 'password', 'demo_acceso_web']);
        if ($revocar) {
            $usuario->forceFill(['version_acceso' => $usuario->version_acceso + 1, 'remember_token' => Str::random(60)]);
        }
        $usuario->save();
        if ($revocar) {
            DB::table(config('session.table', 'sessions'))->where('user_id', $usuario->id)
                ->when($sesion, fn ($query) => $query->where('id', '!=', $sesion))->delete();
            $usuario->tokens()->delete();
        }
    }

    public static function comprobarAdministradores(iterable $usuarios): void
    {
        $administradores = collect($usuarios);
        if ($administradores->contains(fn (User $u) => self::esAdministradorAdmitido($u->getOriginal()))
            && !$administradores->contains(fn (User $u) => self::esAdministradorAdmitido($u->getAttributes()))) {
            throw ValidationException::withMessages(['email' => 'Conserva al menos un superadministrador activo con un correo admitido.']);
        }
    }

    private static function esAdministradorAdmitido(array $datos): bool
    {
        return $datos['activo'] && $datos['rol'] === User::ROLE_SUPER_ADMIN && self::correoAdmitido($datos['email']);
    }
}
