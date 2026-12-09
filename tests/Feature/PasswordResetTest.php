<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\CorreoSaliente;
use App\Services\CredencialesIntegraciones;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Laravel\Fortify\Features;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        app(CredencialesIntegraciones::class)->guardar('correo', [
            'activo' => true, 'remitente' => 'avisos.qa@gmail.com', 'nombre' => 'Control QA',
        ], 'abcdefghijklmnop');
    }

    public function test_reset_password_link_screen_can_be_rendered(): void
    {
        if (! Features::enabled(Features::resetPasswords())) {
            $this->markTestSkipped('Password updates are not enabled.');
        }

        $response = $this->get('/forgot-password');

        $response->assertOk()->assertSee('Recuperar contraseña')->assertSee('Volver a iniciar sesión');
    }

    public function test_reset_password_link_can_be_requested(): void
    {
        if (! Features::enabled(Features::resetPasswords())) {
            $this->markTestSkipped('Password updates are not enabled.');
        }

        Notification::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', [
            'email' => $user->email,
        ]);

        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $mensaje) use ($user) {
            $correo = $mensaje->toMail($user);
            $this->assertSame(CorreoSaliente::MAILER, $correo->mailer);
            $this->assertSame(['avisos.qa@gmail.com', 'Control QA'], $correo->from);
            $this->assertStringStartsWith(rtrim(config('app.url'), '/').'/reset-password/', $correo->actionUrl);

            return true;
        });
    }

    public function test_reset_password_screen_can_be_rendered(): void
    {
        if (! Features::enabled(Features::resetPasswords())) {
            $this->markTestSkipped('Password updates are not enabled.');
        }

        Notification::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', [
            'email' => $user->email,
        ]);

        Notification::assertSentTo($user, ResetPassword::class, function (object $notification) {
            $response = $this->get('/reset-password/'.$notification->token);

            $response->assertOk()->assertHeader('Referrer-Policy', 'no-referrer')->assertSee('Crear nueva contraseña');

            return true;
        });
    }

    public function test_password_can_be_reset_with_valid_token(): void
    {
        if (! Features::enabled(Features::resetPasswords())) {
            $this->markTestSkipped('Password updates are not enabled.');
        }

        Notification::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', [
            'email' => $user->email,
        ]);

        Notification::assertSentTo($user, ResetPassword::class, function (object $notification) use ($user) {
            $response = $this->post('/reset-password', [
                'token' => $notification->token,
                'email' => $user->email,
                'password' => 'password',
                'password_confirmation' => 'password',
            ]);

            $response->assertSessionHasNoErrors();

            return true;
        });
    }

    public function test_la_respuesta_es_la_misma_para_cuentas_inexistentes_y_cuando_el_envio_esta_pausado(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        app(CredencialesIntegraciones::class)->guardar('correo', [
            'activo' => false, 'remitente' => 'avisos.qa@gmail.com', 'nombre' => 'Control QA',
        ], null);

        $existente = $this->postJson('/forgot-password', ['email' => $user->email])->assertOk();
        $inexistente = $this->postJson('/forgot-password', ['email' => 'inexistente@gmail.com'])->assertOk();

        $this->assertSame($existente->json(), $inexistente->json());
        Notification::assertNothingSent();
    }
}
