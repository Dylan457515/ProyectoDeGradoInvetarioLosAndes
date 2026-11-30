<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\LoginRateLimiter;

class IntentosIngreso extends LoginRateLimiter
{
    public function tooManyAttempts(Request $request)
    {
        return $this->limiter->tooManyAttempts($this->claveBloqueo($request), 1);
    }

    public function increment(Request $request)
    {
        $politica = app(Ajustes::class)->valores();
        $segundos = (int) $politica['minutos_bloqueo'] * 60;
        $fallos = $this->limiter->hit($this->throttleKey($request), $segundos);
        $bloqueado = $fallos >= $politica['intentos_login'];
        if ($bloqueado) {
            $this->limiter->hit($this->claveBloqueo($request), $segundos);
            parent::clear($request);
        }
        if ($bloqueado || $fallos === 2) {
            $usuario = User::where('email', $request->input(Fortify::username()))->first(['id', 'almacen_id']);
            app(Auditoria::class)->registrar([
                'almacen_id' => $usuario?->almacen_id,
                'user_id' => $usuario?->id,
                'id_registro_afectado' => $usuario?->id,
                'tipo_evento' => $bloqueado ? 'bloqueo' : 'intentos_fallidos',
                'modulo_afectado' => 'autenticacion',
                'origen' => 'autenticacion_web',
                'valores_nuevos' => [
                    'intentos_fallidos' => $fallos,
                    'limite' => (int) $politica['intentos_login'],
                    'bloqueo_segundos' => $bloqueado ? $segundos : 0,
                    'referencia_cuenta' => hash_hmac('sha256', $this->throttleKey($request), config('app.key')),
                ],
            ]);
        }
    }

    public function availableIn(Request $request)
    {
        return $this->limiter->availableIn($this->claveBloqueo($request));
    }

    public function claveExclusion(Request $request): string
    {
        return $this->throttleKey($request).':exclusion';
    }

    public function fallos(Request $request): int
    {
        return $this->limiter->attempts($this->throttleKey($request));
    }

    protected function throttleKey(Request $request)
    {
        $correo = Str::transliterate(Str::lower(trim((string) $request->input(Fortify::username()))));
        return 'control:ingreso:'.hash('sha256', $correo);
    }

    private function claveBloqueo(Request $request): string
    {
        return $this->throttleKey($request).':bloqueo';
    }
}
