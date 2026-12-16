<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ComprobarIntentosIngreso;
use App\Actions\Fortify\ResetUserPassword;
use App\Actions\Fortify\UpdateUserPassword;
use App\Actions\Fortify\UpdateUserProfileInformation;
use App\Http\Controllers\ConfirmacionSensibleController;
use App\Http\Responses\SolicitudRecuperacion;
use App\Services\CorreoSaliente;
use App\Services\Marca;
use App\Services\IntentosIngreso;
use App\Services\AccesoUsuarios;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\ServiceProvider;
use Illuminate\Notifications\Messages\MailMessage;
use Laravel\Fortify\Actions\RedirectIfTwoFactorAuthenticatable;
use Laravel\Fortify\Actions\AttemptToAuthenticate;
use Laravel\Fortify\Actions\CanonicalizeUsername;
use Laravel\Fortify\Actions\PrepareAuthenticatedSession;
use Laravel\Fortify\Contracts\RedirectsIfTwoFactorAuthenticatable;
use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse;
use Laravel\Fortify\Contracts\SuccessfulPasswordResetLinkRequestResponse;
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
        $this->app->bind(FailedPasswordResetLinkRequestResponse::class, SolicitudRecuperacion::class);
        $this->app->bind(SuccessfulPasswordResetLinkRequestResponse::class, SolicitudRecuperacion::class);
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
        Fortify::loginView(fn () => response()->view('auth.login')->header('Cache-Control', 'no-store'));
        Fortify::resetPasswordView(fn (Request $request) => response()->view('auth.reset-password', compact('request'))
            ->header('Cache-Control', 'private, no-store')->header('Referrer-Policy', 'no-referrer'));
        ResetPassword::toMailUsing(function ($usuario, string $token): MailMessage {
            $empresa = app(Marca::class)->datos()['empresa'];
            $enlace = rtrim(config('app.url'), '/').route('password.reset', [
                'token' => $token, 'email' => $usuario->getEmailForPasswordReset(),
            ], false);
            $minutos = config('auth.passwords.'.config('fortify.passwords').'.expire', 60);
            $mensaje = (new MailMessage)
                ->subject('Restablece tu contraseña · '.$empresa)
                ->greeting('Recupera el acceso a '.$empresa)
                ->line('Se solicitó cambiar la contraseña de tu cuenta.')
                ->action('Crear nueva contraseña', $enlace)
                ->line("El enlace vence en {$minutos} minutos.")
                ->line('Si no solicitaste el cambio, puedes ignorar el mensaje.')
                ->salutation('Equipo de '.$empresa);

            if (app(CorreoSaliente::class)->configuraEnPanel()) {
                $remitente = config('mail.mailers.'.CorreoSaliente::MAILER.'.from');
                $mensaje->mailer(CorreoSaliente::MAILER)->from($remitente['address'], $remitente['name']);
            }

            return $mensaje;
        });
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

        RateLimiter::for('recuperacion', fn (Request $request) => $request->routeIs('password.email')
            ? Limit::perMinute(5)->by($request->ip()) : Limit::none());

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
