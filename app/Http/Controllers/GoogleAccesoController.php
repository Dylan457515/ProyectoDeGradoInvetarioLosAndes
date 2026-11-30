<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AccesoUsuarios;
use App\Services\Auditoria;
use App\Services\CredencialesIntegraciones;
use App\Services\EstadoIntegraciones;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\Exception\TransferException;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Laravel\Socialite\Two\GoogleProvider;

class GoogleAccesoController
{
    public static function disponible(): bool
    {
        $google = app(CredencialesIntegraciones::class)->enAjustes('google');

        return $google['activo'] && filled($google['cliente']) && $google['clave_configurada'];
    }

    public function iniciar(EstadoIntegraciones $estados)
    {
        abort_unless(self::disponible(), 404);
        try {
            return $this->proveedor()->with(['prompt' => 'select_account'])->redirect();
        } catch (DecryptException) {
            $estados->registrar('google', false, 'No se pudo leer el secreto de Google. Guárdalo de nuevo.');
            return $this->denegado();
        }
    }

    public function volver(Request $request, Auditoria $auditoria, EstadoIntegraciones $estados)
    {
        abort_unless(self::disponible(), 404);
        if (!$request->filled('code') || $request->has('error')) {
            return $this->denegado();
        }
        try {
            $perfil = $this->proveedor()->user();
        } catch (DecryptException) {
            $estados->registrar('google', false, 'No se pudo leer el secreto de Google. Guárdalo de nuevo.');
            return $this->denegado();
        } catch (InvalidStateException|TransferException $error) {
            $codigo = $error instanceof RequestException ? $error->getResponse()?->getStatusCode() : null;
            if ($error instanceof ConnectException || in_array($codigo, [401, 403], true) || ($codigo !== null && $codigo >= 500)) {
                $estados->registrar('google', false, 'Google no completó la conexión. Revisa las credenciales y vuelve a intentar.');
            }
            return $this->denegado();
        }
        $correo = strtolower((string) $perfil->getEmail());
        $sub = (string) $perfil->getId();
        if (!filter_var($correo, FILTER_VALIDATE_EMAIL) || !str_ends_with($correo, '@gmail.com') ||
            !AccesoUsuarios::correoAdmitido($correo) || $sub === '' || strlen($sub) > 191 ||
            filter_var($perfil->getRaw()['email_verified'] ?? false, FILTER_VALIDATE_BOOL) !== true) {
            return $this->denegado();
        }

        $usuario = DB::transaction(function () use ($correo, $sub, $auditoria) {
            $usuario = User::where('email', $correo)->lockForUpdate()->first();
            if (!$usuario?->activo || $usuario->demo_acceso ||
                ($usuario->google_sub !== null && $usuario->google_sub !== $sub) ||
                User::where('google_sub', $sub)->whereKeyNot($usuario->id)->exists()) {
                return null;
            }
            if ($usuario->google_sub === null) {
                $usuario->forceFill(['google_sub' => $sub, 'email_verified_at' => now()])->save();
                $auditoria->registrar([
                    'almacen_id' => $usuario->almacen_id, 'user_id' => $usuario->id,
                    'tipo_evento' => 'vinculacion_google', 'modulo_afectado' => 'autenticacion',
                    'id_registro_afectado' => $usuario->id,
                ]);
            }
            return $usuario;
        });
        if (!$usuario) {
            return $this->denegado();
        }
        $estados->registrar('google', true, 'Google autorizó el acceso de una cuenta habilitada en el sistema.');

        $request->session()->regenerate(true);
        $request->session()->forget(['login.id', 'login.remember', 'auth.password_confirmed_at', 'control.version_acceso']);
        if ($usuario->hasEnabledTwoFactorAuthentication()) {
            $request->session()->put([
                'login.id' => $usuario->id, 'login.remember' => false,
                'control.reto_version' => $usuario->version_acceso,
            ]);
            return to_route('two-factor.login');
        }
        Auth::guard('web')->login($usuario);
        $request->session()->put('control.version_acceso', $usuario->version_acceso);
        return redirect()->intended(route('admin.dashboard'));
    }

    private function denegado()
    {
        return to_route('login')->withErrors(['email' => 'Usa la cuenta Gmail verificada que registró el administrador o vuelve a iniciar la conexión con Google.']);
    }

    private function proveedor()
    {
        $credenciales = app(CredencialesIntegraciones::class);
        if (!$credenciales->enAjustes('google')['guardado_en_panel']) {
            return Socialite::driver('google');
        }

        $google = $credenciales->valores('google');
        return Socialite::buildProvider(GoogleProvider::class, [
            'client_id' => $google['cliente'],
            'client_secret' => $google['secreto'],
            'redirect' => config('services.google.redirect'),
        ]);
    }
}
