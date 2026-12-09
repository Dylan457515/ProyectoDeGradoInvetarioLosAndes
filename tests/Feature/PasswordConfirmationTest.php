<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PasswordConfirmationTest extends TestCase
{
    use RefreshDatabase;

    public function test_confirm_password_screen_can_be_rendered(): void
    {
        $user = User::factory()->withPersonalTeam()->create();

        $response = $this->actingAs($user)->get('/user/confirm-password');

        $response->assertOk()->assertSee('id="confirmar-accion"', false)
            ->assertSee('Confirma tu contraseña')->assertSee('data-menu-cuenta', false)
            ->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_cancelar_la_confirmacion_de_usuarios_vuelve_al_listado(): void
    {
        $admin = User::factory()->create(['rol' => User::ROLE_SUPER_ADMIN]);
        $usuario = User::factory()->create();
        $edicion = route('admin.usuarios.edit', $usuario);
        $confirmar = route('password.confirm');

        $this->actingAs($admin)->get($edicion)->assertRedirect($confirmar);
        $this->get($confirmar)->assertOk()->assertSeeText('Usuarios')->assertSee('id="confirmar-accion"', false);
        $this->post(route('password.confirm.cancelar'))->assertRedirect(route('admin.usuarios.index'))
            ->assertSessionMissing('url.intended')->assertSessionMissing('auth.password_confirmed_at');

        $this->get($edicion)->assertRedirect($confirmar);
        $this->post($confirmar, ['password' => 'password'])->assertRedirect($edicion);
        $this->get($edicion)->assertOk();
    }

    public function test_el_panel_consulta_la_confirmacion_sin_redireccion_y_usa_la_misma_vigencia(): void
    {
        $admin = User::factory()->create(['rol' => User::ROLE_SUPER_ADMIN]);
        $estado = route('password.confirm.estado');
        $usuarios = route('admin.usuarios.index');
        $edicion = route('admin.usuarios.edit', $admin);

        $this->getJson($estado)->assertUnauthorized();
        $this->actingAs($admin)->getJson($estado)->assertOk()->assertExactJson(['vigente' => false]);
        $this->get($usuarios)->assertOk()->assertSee('id="confirmar-accion-panel"', false)
            ->assertSee('data-confirmacion-sensible', false);
        $this->postJson(route('password.confirm.store'), ['password' => 'incorrecta'])->assertUnprocessable();
        $this->getJson($estado)->assertExactJson(['vigente' => false]);
        $this->postJson(route('password.confirm.store'), ['password' => 'password'])->assertCreated()
            ->assertSessionMissing('url.intended');
        $this->getJson($estado)->assertExactJson(['vigente' => true]);
        $this->get($edicion)->assertOk();
        $this->travel(301)->seconds();
        $this->getJson($estado)->assertExactJson(['vigente' => false]);
        $this->getJson($edicion)->assertStatus(423);
    }

    public function test_password_can_be_confirmed(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/user/confirm-password', [
            'password' => 'password',
        ]);

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();
    }

    public function test_password_is_not_confirmed_with_invalid_password(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/user/confirm-password', [
            'password' => 'wrong-password',
        ]);

        $response->assertSessionHasErrors();
    }
}
