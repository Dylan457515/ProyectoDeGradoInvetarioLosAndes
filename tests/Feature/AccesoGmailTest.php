<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\AbstractProvider;
use Laravel\Socialite\Two\InvalidStateException;
use Laravel\Socialite\Two\User as PerfilGoogle;
use Mockery;
use Tests\TestCase;

class AccesoGmailTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['control.dominio_acceso' => 'gmail.com']);
    }

    public function test_habilitacion_de_demo_web_renueva_la_clave_y_conserva_la_restriccion_de_correo(): void
    {
        $demo = User::factory()->create([
            'email' => 'auditor.qa@gmail.com', 'rol' => User::ROLE_AUDITOR, 'demo_acceso' => true,
        ]);
        $real = User::factory()->create(['email' => 'persona.qa@gmail.com']);
        $claveReal = $real->password;
        $this->postJson('/login', ['email' => $demo->email, 'password' => 'password'])->assertUnprocessable();

        $this->assertSame(0, Artisan::call('control:habilitar-demo-web'));
        [$correo, $clave] = explode("\t", trim(Artisan::output()));
        $this->assertSame($demo->email, $correo);
        $this->assertSame($claveReal, $real->fresh()->password);
        $this->assertSame(User::ROLE_AUDITOR, $demo->fresh()->rol);
        $this->assertTrue($demo->fresh()->demo_acceso);
        $this->assertSame(0, Artisan::call('control:habilitar-demo-web'));
        $this->assertEmpty(trim(Artisan::output()));

        Notification::fake();
        $demo->fresh()->sendPasswordResetNotification('token-de-prueba');
        Notification::assertNothingSent();

        $this->postJson('/login', ['email' => $correo, 'password' => 'password'])->assertUnprocessable();
        $this->postJson('/login', ['email' => $correo, 'password' => $clave])->assertSuccessful();
        $this->assertAuthenticatedAs($demo);
        $this->get('/admin')->assertOk();
    }

    public function test_admin_anterior_puede_migrar_su_correo_y_luego_solo_ingresan_cuentas_gmail(): void
    {
        $admin = User::factory()->create(['email' => 'admin@control.example', 'rol' => User::ROLE_SUPER_ADMIN]);
        $legado = User::factory()->create(['email' => 'operador@control.example']);
        $this->postJson('/login', ['email' => $legado->email, 'password' => 'password'])->assertUnprocessable();
        $this->post('/login', ['email' => $admin->email, 'password' => 'password'])->assertRedirect();
        $editar = route('admin.usuarios.edit', $admin);
        $this->get('/admin')->assertRedirect($editar);
        $this->get($editar)->assertRedirect(route('password.confirm'));
        $this->post(route('password.confirm'), ['password' => 'password'])->assertRedirect($editar);
        $this->get($editar)->assertOk()->assertSee('Actualiza el correo');
        $this->put(route('admin.usuarios.update', $admin), [
            'name' => $admin->name, 'email' => 'ADMIN.QA@gmail.com', 'rol' => User::ROLE_SUPER_ADMIN, 'activo' => '1',
        ])->assertRedirect(route('admin.usuarios.index'));
        $this->assertSame('admin.qa@gmail.com', $admin->fresh()->email);
        $this->assertSame(1, $admin->fresh()->version_acceso);
        $this->get(route('admin.usuarios.index'))->assertOk();
        $this->post('/logout');
        $this->postJson('/login', ['email' => 'admin@control.example', 'password' => 'password'])->assertUnprocessable();
        $this->postJson('/login', ['email' => 'admin.qa@gmail.com', 'password' => 'password'])->assertSuccessful();
    }

    public function test_google_requiere_estado_y_correo_verificado_y_preserva_el_segundo_factor_opcional(): void
    {
        $cuenta = User::factory()->create(['email' => 'operador.qa@gmail.com']);
        config(['services.google.client_id' => 'id-qa', 'services.google.client_secret' => 'secreto-qa']);
        $proveedor = Mockery::mock(AbstractProvider::class);
        $sinVerificar = (new PerfilGoogle)->setRaw(['email_verified' => false])->map(['id' => 'sub-qa', 'email' => $cuenta->email]);
        $perfil = (new PerfilGoogle)->setRaw(['email_verified' => true])->map(['id' => 'sub-qa', 'email' => $cuenta->email]);
        $proveedor->shouldReceive('user')->once()->andThrow(InvalidStateException::class);
        $proveedor->shouldReceive('user')->once()->andReturn($sinVerificar);
        $proveedor->shouldReceive('user')->twice()->andReturn($perfil);
        Socialite::shouldReceive('driver')->with('google')->andReturn($proveedor);

        $ruta = route('google.respuesta', ['code' => 'codigo-qa']);
        $this->get($ruta)->assertRedirect(route('login'))->assertSessionHasErrors('email');
        $this->get($ruta)->assertRedirect(route('login'))->assertSessionHasErrors('email');
        $this->assertNull($cuenta->fresh()->google_sub);
        $this->get($ruta)->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($cuenta);
        $this->assertSame('sub-qa', $cuenta->fresh()->google_sub);
        $this->assertDatabaseHas('estado_integraciones', ['servicio' => 'google', 'conectado' => true]);
        $this->post('/logout');

        app(EnableTwoFactorAuthentication::class)($cuenta);
        $cuenta->forceFill(['two_factor_confirmed_at' => now()])->save();
        $this->get($ruta)->assertRedirect(route('two-factor.login'))->assertSessionHas('login.id', $cuenta->id);
        $this->assertGuest();
        $codigo = $cuenta->recoveryCodes()[0];
        $this->post(route('two-factor.login'), ['recovery_code' => $codigo])->assertRedirect();
        $this->assertAuthenticatedAs($cuenta);
        $this->assertNotContains($codigo, $cuenta->fresh()->recoveryCodes());
        $this->assertDatabaseHas('auditoria_pendiente', ['tipo_evento' => 'vinculacion_google', 'user_id' => $cuenta->id]);
    }

    public function test_admin_demo_local_puede_abrir_modulos_cancelar_y_cerrar_sesion_durante_la_transicion(): void
    {
        $this->app->detectEnvironment(fn () => 'local');
        config(['control.demo' => true, 'app.url' => 'http://localhost', 'broadcasting.default' => 'reverb']);
        $admin = User::factory()->create(['email' => 'admin@control.example', 'rol' => User::ROLE_SUPER_ADMIN]);
        $token = \Illuminate\Support\Str::random(40);
        $this->withSession(['_token' => $token])->post('/login', [
            '_token' => $token, 'email' => $admin->email, 'password' => 'password',
        ])->assertRedirect();
        $this->get('/admin')->assertOk()->assertSee('Configurar mi Gmail')->assertDontSee('data-reverb-key');
        $this->get('/admin/proveedores')->assertOk();
        $this->get(route('admin.usuarios.index'))->assertOk();
        $this->withSession(['auth.password_confirmed_at' => now()->timestamp])
            ->get(route('admin.usuarios.edit', $admin))->assertOk()->assertSee('Volver al inicio');
        $this->get('http://control.test/admin')->assertRedirect(route('admin.usuarios.edit', $admin));
        $this->post('/logout', ['_token' => session()->token()])->assertRedirect();
        $this->assertGuest();
        $this->get('/admin')->assertRedirect(route('login'));
    }

    public function test_entrar_desde_marcador_de_edicion_abre_panel_y_el_editor_permanece_accesible(): void
    {
        $admin = User::factory()->create(['email' => 'administracion.qa@gmail.com', 'rol' => User::ROLE_SUPER_ADMIN]);
        $editar = route('admin.usuarios.edit', $admin);

        $this->get($editar)->assertRedirect(route('login'))->assertSessionHas('url.intended', $editar);
        $this->get(route('login'))->assertOk()->assertSessionMissing('url.intended');
        $this->withSession(['url.intended' => $editar])->post('/login', [
            'email' => $admin->email, 'password' => 'password',
        ])->assertRedirect(route('admin.dashboard'));
        $this->get('/admin/proveedores')->assertOk();
        $this->get($editar)->assertRedirect(route('password.confirm'));
        $this->get(route('password.confirm'))->assertOk()->assertSee('Volver al inicio')->assertSee('Cerrar sesión');
        $this->post(route('password.confirm'), ['password' => 'password'])->assertRedirect($editar);
        $this->get($editar)->assertOk()->assertSee('Volver al inicio')->assertSee('Cerrar sesión');
        $this->post('/logout')->assertRedirect();
        $this->assertGuest();
    }

    public function test_editar_el_rol_cierra_sesiones_revoca_tokens_y_caduca_un_reto_pendiente(): void
    {
        $admin = User::factory()->create(['email' => 'gerencia.qa@gmail.com', 'rol' => User::ROLE_SUPER_ADMIN]);
        $cuenta = User::factory()->create(['email' => 'bodega.qa@gmail.com', 'rol' => User::ROLE_BODEGUERO]);
        $cuenta->createToken('Lector QA', ['inventario:leer'], now()->addDay());
        DB::table('sessions')->insert([
            'id' => 'dispositivo-qa', 'user_id' => $cuenta->id, 'payload' => '', 'last_activity' => now()->timestamp,
        ]);
        app(EnableTwoFactorAuthentication::class)($cuenta);
        $cuenta->forceFill(['two_factor_confirmed_at' => now()])->save();

        $this->post('/login', ['email' => $cuenta->email, 'password' => 'password'])->assertRedirect(route('two-factor.login'));
        $this->assertGuest();
        $this->actingAs($admin)->withSession(['auth.password_confirmed_at' => now()->timestamp])
            ->put(route('admin.usuarios.update', $cuenta), [
                'name' => $cuenta->name, 'email' => $cuenta->email, 'rol' => User::ROLE_VENDEDOR, 'activo' => '1',
            ])->assertRedirect(route('admin.usuarios.index'));
        $this->assertDatabaseMissing('sessions', ['id' => 'dispositivo-qa']);
        $this->assertSame(0, $cuenta->tokens()->count());
        $this->assertSame(1, $cuenta->fresh()->version_acceso);
        $this->assertNotSame($cuenta->getRememberToken(), $cuenta->fresh()->getRememberToken());
        auth()->guard('web')->logout();
        $this->get(route('two-factor.login'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_modo_https_rechaza_envios_http_y_redirige_navegacion(): void
    {
        config(['control.https_obligatorio' => true, 'app.url' => 'https://control.test']);
        $this->get('http://control.test/login')->assertStatus(308)->assertRedirect('https://control.test/login');
        $this->post('http://control.test/login', [])->assertBadRequest();
        $this->get('https://control.test/login')->assertOk();
        $this->get('/up')->assertOk();
    }

    public function test_cuentas_demo_migradas_preservan_identidad_y_rechazan_google(): void
    {
        $this->app->detectEnvironment(fn () => 'local');
        config(['control.demo' => true, 'app.url' => 'http://localhost',
            'services.google.client_id' => 'id-qa', 'services.google.client_secret' => 'secreto-qa']);
        $admin = User::factory()->create(['email' => 'admin@control.example', 'rol' => User::ROLE_SUPER_ADMIN]);
        $this->artisan('control:correos-demo')->assertSuccessful();
        $actualizado = $admin->fresh();
        $this->assertSame('admin@gmail.com', $actualizado->email);
        $this->assertSame(User::ROLE_SUPER_ADMIN, $actualizado->rol);
        $this->assertTrue($actualizado->demo_acceso);
        $this->assertNotSame($admin->password, $actualizado->password);

        $proveedor = Mockery::mock(AbstractProvider::class);
        $perfil = (new PerfilGoogle)->setRaw(['email_verified' => true])->map(['id' => 'sub-qa', 'email' => $actualizado->email]);
        $proveedor->shouldReceive('user')->once()->andReturn($perfil);
        Socialite::shouldReceive('driver')->with('google')->andReturn($proveedor);
        $this->get(route('google.respuesta', ['code' => 'codigo-qa']))->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertNull($admin->fresh()->google_sub);
    }
}
