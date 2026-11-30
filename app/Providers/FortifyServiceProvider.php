<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ComprobarIntentosIngreso;
use App\Actions\Fortify\ResetUserPassword;
use App\Actions\Fortify\UpdateUserPassword;
use App\Actions\Fortify\UpdateUserProfileInformation;
use App\Http\Controllers\ConfirmacionSensibleController;
use App\Services\IntentosIngreso;
use App\Services\AccesoUsuarios;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\ServiceProvider;
use Laravel\Fortify\Actions\RedirectIfTwoFactorAuthenticatable;
use Laravel\Fortify\Actions\AttemptToAuthenticate;
use Laravel\Fortify\Actions\CanonicalizeUsername;
use Laravel\Fortify\Actions\PrepareAuthenticatedSession;
use Laravel\Fortify\Contracts\RedirectsIfTwoFactorAuthenticatable;
use Laravel\Fortify\Features;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\LoginRateLimiter;

class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(LoginRateLimiter::class, IntentosIngreso::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Fortify::createUsersUsing(CreateNewUser::class);
        Fortify::updateUserProfileInformationUsing(UpdateUserProfileInformation::class);
        Fortify::updateUserPasswordsUsing(UpdateUserPassword::class);
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
        Fortify::confirmPasswordView(fn (Request $request) => app(ConfirmacionSensibleController::class)->mostrar($request));
        Fortify::redirectUserForTwoFactorAuthenticationUsing(RedirectIfTwoFactorAuthenticatable::class);
        Fortify::authenticateThrough(fn () => [
            config('fortify.lowercase_usernames') ? CanonicalizeUsername::class : null,
            ComprobarIntentosIngreso::class,
            \App\Actions\Fortify\VerificarCaptcha::class,
            Features::enabled(Features::twoFactorAuthentication()) ? RedirectsIfTwoFactorAuthenticatable::class : null,
            AttemptToAuthenticate::class,
            PrepareAuthenticatedSession::class,
        ]);
        Fortify::authenticateUsing(function (Request $request) {
            $proveedor = Auth::guard(config('fortify.guard'))->getProvider();
            $credenciales = [Fortify::username() => $request->input(Fortify::username()),
                'password' => $request->input('password'), 'activo' => true];
            $usuario = $proveedor->retrieveByCredentials($credenciales);
            if ($usuario && AccesoUsuarios::puedeAutenticarse($usuario) && $proveedor->validateCredentials($usuario, $credenciales)) {
                $proveedor->rehashPasswordIfRequired($usuario, $credenciales);
                $request->session()->put('control.reto_version', $usuario->version_acceso);
                return $usuario;
            }
            return null;
        });

        RateLimiter::for('two-factor', function (Request $request) {
            return Limit::perMinute(5)->by($request->session()->get('login.id'));
        });

        RateLimiter::for('confirmacion-sensible', fn (Request $request) =>
            $request->routeIs('password.confirm.store', 'admin.configuracion.credenciales.confirmar.store')
                ? Limit::perMinute(5)->by((string) ($request->user()?->getAuthIdentifier() ?? $request->ip()))
                : Limit::none()
        );

        RateLimiter::for('passkeys', function (Request $request) {
            $credentialId = $request->input('credential.id');

            return Limit::perMinute(10)->by(
                ($credentialId ?: $request->session()->getId()).'|'.$request->ip()
            );
        });
    }
}
