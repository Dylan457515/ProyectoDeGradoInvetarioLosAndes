<?php

namespace App\Actions\Fortify;

use App\Services\IntentosIngreso;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Laravel\Fortify\Actions\EnsureLoginIsNotThrottled;

class ComprobarIntentosIngreso
{
    public function handle(Request $request, callable $next)
    {
        $intentos = app(IntentosIngreso::class);
        try {
            return Cache::lock($intentos->claveExclusion($request), 20)->block(3, fn () =>
                app(EnsureLoginIsNotThrottled::class)->handle($request, $next)
            );
        } catch (LockTimeoutException) {
            abort(429, 'Hay otra solicitud de acceso en curso. Inténtalo en unos segundos.', ['Retry-After' => '3']);
        }
    }
}
