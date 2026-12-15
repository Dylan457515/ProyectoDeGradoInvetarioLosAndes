<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Fortify\Features;
use Laravel\Jetstream\Http\Livewire\TwoFactorAuthenticationForm;
use Livewire\Livewire;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class TwoFactorAuthenticationSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_two_factor_authentication_can_be_enabled(): void
    {
        if (! Features::canManageTwoFactorAuthentication()) {
            $this->markTestSkipped('Two factor authentication is not enabled.');
        }

        $this->actingAs($user = User::factory()->create());

        $this->withSession(['auth.password_confirmed_at' => time()]);

        Livewire::test(TwoFactorAuthenticationForm::class)
            ->call('enableTwoFactorAuthentication');

        $user = $user->fresh();

        $this->assertNotNull($user->two_factor_secret);
        $this->assertCount(8, $user->recoveryCodes());
    }

    public function test_recovery_codes_can_be_regenerated(): void
    {
        if (! Features::canManageTwoFactorAuthentication()) {
            $this->markTestSkipped('Two factor authentication is not enabled.');
        }

        $this->actingAs($user = User::factory()->create());

        $this->withSession(['auth.password_confirmed_at' => time()]);

        $component = Livewire::test(TwoFactorAuthenticationForm::class)
            ->call('enableTwoFactorAuthentication')
            ->call('regenerateRecoveryCodes');

        $user = $user->fresh();

        $component->call('regenerateRecoveryCodes');

        $this->assertCount(8, $user->recoveryCodes());
        $this->assertCount(8, array_diff($user->recoveryCodes(), $user->fresh()->recoveryCodes()));
    }

    public function test_el_siguiente_ingreso_pide_un_codigo_si_la_activacion_ya_fue_confirmada(): void
    {
        config(['control.dominio_acceso' => 'gmail.com']);
        $usuario = User::factory()->create(['email' => 'segundo-factor.qa@gmail.com']);
        $acceso = ['email' => $usuario->email, 'password' => 'password'];
        $autenticador = new class extends Google2FA
        {
            public int $periodo = 60_000_000;

            public function getTimestamp()
            {
                return $this->periodo;
            }
        };
        $this->app->instance(Google2FA::class, $autenticador);
        $this->actingAs($usuario)->withSession(['auth.password_confirmed_at' => time()]);
        Livewire::test(TwoFactorAuthenticationForm::class)
            ->call('enableTwoFactorAuthentication')
            ->assertSee('Confirma un código para terminar la activación.');
        $this->assertNull($usuario->fresh()->two_factor_confirmed_at);

        $this->post('/logout');
        $this->post('/login', $acceso)->assertRedirect(route('admin.dashboard', absolute: false));
        $this->assertAuthenticatedAs($usuario);

        $this->withSession(['auth.password_confirmed_at' => time()]);
        $configuracion = Livewire::test(TwoFactorAuthenticationForm::class)
            ->call('enableTwoFactorAuthentication');
        $secreto = decrypt($usuario->fresh()->two_factor_secret);
        $configuracion->set('code', $autenticador->getCurrentOtp($secreto))
            ->call('confirmTwoFactorAuthentication')
            ->assertHasNoErrors()
            ->assertSee('La verificación en dos pasos está activada.');
        $this->assertNotNull($usuario->fresh()->two_factor_confirmed_at);

        $autenticador->periodo++;
        $this->post('/logout');
        $this->post('/login', $acceso)->assertRedirect(route('two-factor.login'));
        $this->assertGuest();
        $this->get(route('two-factor.login'))->assertOk()
            ->assertSee('aria-label="Identidad del sistema"', false)
            ->assertSee('Verificación en dos pasos')
            ->assertSee('Código de verificación')
            ->assertSee('Usar un código de recuperación');
        $this->postJson(route('two-factor.login.store'), ['code' => 'invalido'])->assertUnprocessable();
        $this->assertGuest();

        $this->post(route('two-factor.login.store'), ['code' => $autenticador->getCurrentOtp($secreto)])
            ->assertRedirect(route('admin.dashboard', absolute: false));
        $this->assertAuthenticatedAs($usuario);
    }

    public function test_two_factor_authentication_can_be_disabled(): void
    {
        if (! Features::canManageTwoFactorAuthentication()) {
            $this->markTestSkipped('Two factor authentication is not enabled.');
        }

        $this->actingAs($user = User::factory()->create());

        $this->withSession(['auth.password_confirmed_at' => time()]);

        $component = Livewire::test(TwoFactorAuthenticationForm::class)
            ->call('enableTwoFactorAuthentication');

        $this->assertNotNull($user->fresh()->two_factor_secret);

        $component->call('disableTwoFactorAuthentication');

        $this->assertNull($user->fresh()->two_factor_secret);
    }
}
