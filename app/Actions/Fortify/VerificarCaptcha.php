<?php

namespace App\Actions\Fortify;

use App\Services\IntentosIngreso;
use App\Services\CredencialesIntegraciones;
use App\Services\EstadoIntegraciones;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

class VerificarCaptcha
{
    public function handle(Request $request, callable $next)
    {
        $credenciales = app(CredencialesIntegraciones::class);
        $captcha = $credenciales->enAjustes('captcha');
        if (!$captcha['activo'] || !$captcha['sitio'] || !$captcha['clave_configurada']) {
            return $next($request);
        }

        if (app(IntentosIngreso::class)->fallos($request) < max(0, $captcha['desde_fallos'])) {
            return $next($request);
        }

        $token = $request->input('cf-turnstile-response');
        if (!is_string($token) || $token === '' || strlen($token) > 2048) {
            throw ValidationException::withMessages(['email' => 'Completa la verificación de seguridad y vuelve a intentar.']);
        }
        $estados = app(EstadoIntegraciones::class);
        try {
            $respuesta = Http::asForm()->acceptJson()->withoutRedirecting()->connectTimeout(3)->timeout(6)
                ->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                    'secret' => $credenciales->valores('captcha')['secreto'], 'response' => $token,
                ]);
        } catch (ConnectionException|DecryptException $error) {
            $estados->registrar('captcha', false, $error instanceof DecryptException
                ? 'No se pudo leer el secreto de Turnstile. Guárdalo de nuevo.'
                : 'El servidor no pudo conectarse a Cloudflare.');
            throw ValidationException::withMessages(['email' => 'La verificación de seguridad no está disponible. Inténtalo de nuevo.']);
        }

        $host = config('control.captcha.hostname') ?: parse_url(config('app.url'), PHP_URL_HOST);
        if (!$respuesta->successful() || $respuesta->json('success') !== true
            || $respuesta->json('action') !== 'control_login' || $respuesta->json('hostname') !== $host) {
            $errores = (array) $respuesta->json('error-codes', []);
            if (array_intersect(['invalid-input-secret', 'missing-input-secret'], $errores)) {
                $estados->registrar('captcha', false, 'Cloudflare rechazó el secreto de Turnstile.');
            } elseif ($respuesta->serverError() || in_array('internal-error', $errores, true)) {
                $estados->registrar('captcha', false, 'Cloudflare no pudo completar la verificación.');
            }
            throw ValidationException::withMessages(['email' => 'La verificación de seguridad caducó o no es válida. Vuelve a completarla.']);
        }
        $estados->registrar('captcha', true, 'Cloudflare validó un desafío del formulario de acceso.');

        return $next($request);
    }
}
