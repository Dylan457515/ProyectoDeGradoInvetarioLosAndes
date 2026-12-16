<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Ajustes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SeguridadAccesoTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_con_token_caducado_muestra_un_formulario_nuevo_sin_iniciar_sesion(): void
    {
        $this->app->detectEnvironment(fn () => 'local');
        $usuario = User::factory()->create(['activo' => true]);
        $datos = ['email' => $usuario->email, 'password' => 'password'];

        $this->post('/login', [...$datos, '_token' => 'token-caducado'])->assertRedirect(route('login'));
        $this->assertGuest();
        $formulario = $this->get('/login')->assertOk()
            ->assertSee('La página de acceso caducó. Vuelve a ingresar tu correo y contraseña.');
        $this->assertStringContainsString('no-store', $formulario->headers->get('Cache-Control'));
        $this->postJson('/login', [...$datos, '_token' => 'token-caducado'])->assertStatus(419);
        $this->assertGuest();

        $this->post('/login', [...$datos, '_token' => session()->token()])->assertRedirect();
        $this->assertAuthenticatedAs($usuario);
    }

    public function test_bloquea_el_correo_al_tercer_fallo_y_espera_desde_el_ultimo_fallo(): void
    {
        Cache::put(Ajustes::CACHE, ['nombre' => 'Control'], 3600);
        $usuario = User::factory()->create(['activo' => true]);
        $datos = ['email' => $usuario->email, 'password' => 'incorrecta'];

        $this->postJson('/login', $datos)->assertUnprocessable();
        $this->travel(2)->minutes();
        $this->postJson('/login', $datos)->assertUnprocessable();
        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.20'])
            ->postJson('/login', [...$datos, 'email' => strtoupper($usuario->email)])->assertUnprocessable();

        $correctos = [...$datos, 'password' => 'password'];
        $this->postJson('/login', $correctos)->assertTooManyRequests();
        $alertas = DB::table('auditoria_pendiente')->where('user_id', $usuario->id)->orderBy('id')->get();
        $this->assertSame(['intentos_fallidos', 'bloqueo'], $alertas->pluck('tipo_evento')->all());
        $this->assertSame(300, json_decode($alertas[1]->valores_nuevos, true)['bloqueo_segundos']);
        $this->assertStringNotContainsString('incorrecta', $alertas[1]->valores_nuevos);
        $this->travel(4)->minutes();
        $this->postJson('/login', $correctos)->assertTooManyRequests();
        $this->travel(1)->minute();
        $this->postJson('/login', $correctos)->assertSuccessful();
        $this->assertAuthenticatedAs($usuario);
    }

    public function test_politica_editable_restauracion_y_permisos(): void
    {
        $admin = User::factory()->create(['activo' => true, 'rol' => User::ROLE_SUPER_ADMIN]);
        $operador = User::factory()->create(['activo' => true, 'rol' => User::ROLE_GERENTE]);
        $politica = ['intentos_login' => 2, 'minutos_bloqueo' => 1];
        $this->actingAs($operador)->put(route('admin.configuracion.seguridad'), $politica)->assertForbidden();
        $this->post(route('admin.configuracion.restablecer'), ['confirmar_restablecer' => '1'])->assertForbidden();
        $this->actingAs($admin)->withSession(['auth.password_confirmed_at' => now()->timestamp])
            ->put(route('admin.configuracion.seguridad'), $politica)->assertRedirect();
        $this->assertEquals(2, app(Ajustes::class)->valores()['intentos_login']);
        app(Ajustes::class)->guardar([...app(Ajustes::class)->valores(), 'nombre' => 'Control QA']);
        $this->post(route('admin.configuracion.restablecer'))->assertSessionHasErrors('confirmar_restablecer');
        $this->assertSame('Control QA', app(Ajustes::class)->valores()['nombre']);

        auth()->logout();
        $datos = ['email' => $operador->email, 'password' => 'incorrecta'];
        $this->postJson('/login', $datos)->assertUnprocessable();
        $this->postJson('/login', $datos)->assertUnprocessable();
        $this->postJson('/login', [...$datos, 'password' => 'password'])->assertTooManyRequests();
        $this->travel(1)->minute();
        $this->postJson('/login', [...$datos, 'password' => 'password'])->assertSuccessful();
        auth()->logout();

        $this->actingAs($admin)->withSession(['auth.password_confirmed_at' => now()->timestamp])
            ->post(route('admin.configuracion.restablecer'), ['confirmar_restablecer' => '1'])
            ->assertRedirect(route('admin.configuracion.index'));
        $valores = app(Ajustes::class)->valores();
        $this->assertSame('Control', $valores['nombre']);
        $this->assertEquals(3, $valores['intentos_login']);
        $this->assertEquals(5, $valores['minutos_bloqueo']);
    }

    public function test_superadministrador_quita_un_bloqueo_desde_usuarios(): void
    {
        $admin = User::factory()->create(['activo' => true, 'rol' => User::ROLE_SUPER_ADMIN]);
        $usuario = User::factory()->create(['activo' => true]);
        $otro = User::factory()->create(['activo' => true, 'rol' => User::ROLE_GERENTE]);
        $desbloquear = route('admin.usuarios.desbloquear', $usuario);
        $lista = route('admin.usuarios.index');
        $correctos = ['email' => $usuario->email, 'password' => 'password'];

        for ($intento = 0; $intento < 3; $intento++) {
            foreach ([$usuario, $otro] as $cuenta) {
                $this->postJson('/login', ['email' => $cuenta->email, 'password' => 'incorrecta'])->assertUnprocessable();
            }
        }
        $this->postJson('/login', $correctos)->assertTooManyRequests();
        $this->actingAs($otro)->post($desbloquear)->assertForbidden();
        $this->actingAs($admin)->get($lista)->assertOk()->assertSee('Bloqueo temporal')->assertSee($desbloquear);
        $this->postJson($desbloquear)->assertStatus(423);
        $this->withSession(['auth.password_confirmed_at' => now()->timestamp])->post($desbloquear)->assertRedirect($lista);
        $this->get($lista)->assertOk()->assertDontSee($desbloquear);
        $this->post($desbloquear)->assertRedirect($lista);
        $this->assertSame(1, DB::table('auditoria_pendiente')->where('tipo_evento', 'desbloqueo')->count());
        $this->assertDatabaseHas('auditoria_pendiente', [
            'tipo_evento' => 'desbloqueo', 'user_id' => $admin->id, 'id_registro_afectado' => $usuario->id,
        ]);

        auth()->logout();
        $this->postJson('/login', ['email' => $otro->email, 'password' => 'password'])->assertTooManyRequests();
        $this->postJson('/login', $correctos)->assertSuccessful();
        $this->assertAuthenticatedAs($usuario);
    }

    public function test_acciones_sensibles_exigen_confirmar_y_caducan(): void
    {
        $admin = User::factory()->create(['activo' => true, 'rol' => User::ROLE_SUPER_ADMIN]);
        $usuario = User::factory()->create(['activo' => true]);
        $edicion = route('admin.usuarios.edit', $usuario);
        $confirmacion = route('password.confirm');

        $this->actingAs($admin)->put(route('admin.usuarios.update', $usuario))->assertRedirect($confirmacion)
            ->assertSessionHas('url.intended', $edicion);
        $this->post($confirmacion, ['password' => 'incorrecta'])->assertSessionHasErrors('password');
        $this->putJson(route('admin.configuracion.seguridad'), ['intentos_login' => 4, 'minutos_bloqueo' => 10])
            ->assertStatus(423);
        $this->post($confirmacion, ['password' => 'password'])->assertRedirect($edicion);
        $this->get($edicion)->assertOk();
        $this->put(route('admin.configuracion.seguridad'), ['intentos_login' => 4, 'minutos_bloqueo' => 10])->assertRedirect();
        $this->assertEquals(4, app(Ajustes::class)->valores()['intentos_login']);

        $this->travel(301)->seconds();
        $this->postJson(route('admin.configuracion.restablecer'), ['confirmar_restablecer' => '1'])->assertStatus(423);
        $this->assertEquals(4, app(Ajustes::class)->valores()['intentos_login']);
    }
}
