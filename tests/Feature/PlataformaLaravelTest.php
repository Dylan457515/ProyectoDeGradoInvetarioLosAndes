<?php

namespace Tests\Feature;

use App\Livewire\Admin\CampanaAvisos;
use App\Models\Almacenes;
use App\Models\Categorias;
use App\Models\Productos;
use App\Models\User;
use App\Notifications\AvisoOperativo;
use App\Services\AvisosOperativos;
use App\Services\DemandaPredictorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Pulse\Contracts\Storage;
use Laravel\Pulse\Entry;
use Livewire\Livewire;
use Tests\TestCase;

class PlataformaLaravelTest extends TestCase
{
    use RefreshDatabase;

    private Almacenes $sede;
    private Almacenes $otraSede;
    private Productos $producto;

    protected function setUp(): void
    {
        parent::setUp();
        $this->sede = Almacenes::create(['nombre' => 'Sucursal Norte', 'ubicacion' => 'La Paz']);
        $this->otraSede = Almacenes::create(['nombre' => 'Sucursal Sur', 'ubicacion' => 'La Paz']);
        $categoria = Categorias::create(['nombre' => 'Suministros']);
        $this->producto = Productos::create([
            'nombre' => 'Cuaderno QA', 'sku' => 'CUADERNO-QA', 'precio' => 5, 'stock_minimo' => 2,
            'categoria_id' => $categoria->id,
        ]);
    }

    public function test_scheduler_precalcula_y_notifica_sin_repetir_alertas_ni_cruzar_sucursales(): void
    {
        $this->registrarSaldoCero();
        $gerente = $this->operador(User::ROLE_GERENTE);
        $vendedor = $this->operador(User::ROLE_VENDEDOR);
        $this->artisan('control:pronostico')->assertSuccessful();
        $calculado = app(DemandaPredictorService::class)->pronosticoParaPanel($this->sede->id);
        $this->assertSame('Cuaderno QA', $calculado[0]['producto']);
        $this->assertCount(3, $calculado[0]['proyeccion']);
        $this->artisan('control:avisos')->assertSuccessful();
        $this->assertSame(0, app(AvisosOperativos::class)->generar());
        $aviso = $gerente->unreadNotifications()->sole();
        $this->assertSame($this->sede->id, $aviso->data['almacen_id']);
        $this->assertStringContainsString('Sucursal Norte', $aviso->data['mensaje']);

        $this->actingAs($vendedor);
        Livewire::test(CampanaAvisos::class)->call('abrir', $aviso->id)->assertStatus(404);
        Livewire::test(CampanaAvisos::class)->call('leerTodos')->assertHasNoErrors();
        $this->assertSame(0, $vendedor->unreadNotifications()->count());
        $this->assertSame(1, $gerente->unreadNotifications()->count());

        $this->artisan('control:resumen-semanal')->assertSuccessful();
        $this->assertSame(0, app(AvisosOperativos::class)->resumenSemanal());
        $this->assertSame(2, $gerente->unreadNotifications()->count());
        $this->assertSame(1, $vendedor->notifications()->count());
    }

    public function test_api_exige_token_con_vigencia_y_respeta_permiso_y_almacen(): void
    {
        $this->registrarSaldoCero();
        $bodeguero = $this->operador(User::ROLE_BODEGUERO);
        $this->getJson('/api/v1/existencias')->assertUnauthorized();

        $lectura = $bodeguero->createToken('Solo lectura', ['inventario:leer'], now()->addDay());
        $this->withToken($lectura->plainTextToken)->getJson('/api/v1/existencias?sku=CUADERNO-QA')->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.almacen_id', $this->sede->id);
        $this->getJson('/api/v1/productos/CUADERNO-QA')->assertOk()->assertJsonPath('data.nombre', 'Cuaderno QA');
        $this->getJson('/api/v1/existencias?almacen_id='.$this->otraSede->id)->assertForbidden();
        $datos = [
            'almacen_id' => $this->sede->id, 'motivo' => 'Conteo celular QA',
            'lineas' => [['producto_id' => $this->producto->id, 'cantidad' => 3, 'costo' => 2]],
        ];
        $this->postJson('/api/v1/conteos', $datos)->assertForbidden();

        $escritura = $bodeguero->createToken('Lector', ['inventario:leer', 'conteos:registrar'], now()->addDay());
        auth()->forgetGuards();
        $this->withToken($escritura->plainTextToken)
            ->postJson('/api/v1/conteos', [...$datos, 'almacen_id' => $this->otraSede->id])->assertForbidden();
        $this->postJson('/api/v1/conteos', $datos)->assertCreated()->assertJsonPath('data.estado', 'pendiente');
        $this->assertDatabaseCount('conteos_inventario', 1);
        $escritura->accessToken->delete();
        auth()->forgetGuards();
        $this->postJson('/api/v1/conteos', $datos)->assertUnauthorized();
        $vencido = $bodeguero->createToken('Vencido', ['inventario:leer'], now()->subDay());
        auth()->forgetGuards();
        $this->withToken($vencido->plainTextToken)->getJson('/api/v1/almacenes')->assertUnauthorized();
    }

    public function test_la_campana_de_pantallas_protegidas_consulta_y_marca_solo_avisos_permitidos(): void
    {
        $admin = User::factory()->create(['rol' => User::ROLE_SUPER_ADMIN]);
        $otro = $this->operador(User::ROLE_VENDEDOR);
        $destino = route('admin.inventarios.index', absolute: false);
        $datos = ['tipo' => 'stock', 'almacen_id' => $this->sede->id, 'titulo' => 'Aviso visible QA',
            'mensaje' => 'Existencias para revisar', 'ruta' => $destino];
        $admin->notify(new AvisoOperativo($datos));
        $admin->notify(new AvisoOperativo([...$datos, 'titulo' => 'Segundo aviso QA']));
        $otro->notify(new AvisoOperativo([...$datos, 'titulo' => 'Aviso de otro usuario']));
        $ajustes = route('admin.configuracion.correo.index');
        $aviso = $admin->unreadNotifications()->firstOrFail();
        $privado = $otro->unreadNotifications()->sole();

        $this->actingAs($admin)->withSession(['auth.password_confirmed_at' => now()->timestamp]);
        $this->get($ajustes)->assertOk()->assertSee('data-campana-segura', false)->assertSee('Aviso visible QA')
            ->assertDontSee('Aviso de otro usuario');
        $this->post(route('admin.avisos.abrir', $privado->id))->assertNotFound();
        $this->post(route('admin.avisos.abrir', $aviso->id))->assertRedirect($destino);
        $this->assertSame(1, $admin->unreadNotifications()->count());
        $this->postJson(route('admin.avisos.leer-todos'))->assertNoContent();
        $this->assertSame(0, $admin->unreadNotifications()->count());
        $this->assertSame(1, $otro->unreadNotifications()->count());
    }

    public function test_integraciones_requieren_confirmacion_y_no_guardan_la_clave_en_auditoria(): void
    {
        $gerente = $this->operador(User::ROLE_GERENTE);
        $this->actingAs($gerente)->get(route('admin.integraciones.index'))->assertOk()->assertSee('Mis tokens');
        $datos = ['nombre' => 'Inventario móvil QA', 'dias' => '7', 'conteos' => '1'];
        $this->post(route('admin.integraciones.store'), $datos)->assertRedirect(route('password.confirm'));
        $respuesta = $this->withSession(['auth.password_confirmed_at' => now()->timestamp])
            ->post(route('admin.integraciones.store'), $datos)->assertCreated()->assertSee('Token creado')
            ->assertSee('data-menu-cuenta', false)->assertHeader('Cache-Control', 'no-store, private');
        preg_match('/value="([0-9]+\|[A-Za-z0-9]+)"/', $respuesta->getContent(), $coincidencias);
        $this->assertNotEmpty($coincidencias[1]);
        $auditoria = DB::table('auditoria_pendiente')->where('modulo_afectado', 'tokens_api')->sole();
        $this->assertStringNotContainsString($coincidencias[1], $auditoria->valores_nuevos);
        $this->get(route('admin.integraciones.index'))->assertDontSee($coincidencias[1]);
        $token = $gerente->tokens()->sole();
        $this->delete(route('admin.integraciones.destroy', $token->id))->assertRedirect(route('admin.integraciones.index'));
        $this->assertSame(0, $gerente->tokens()->count());
    }

    public function test_pulse_y_los_canales_privados_protegen_el_acceso(): void
    {
        config(['pulse.enabled' => true, 'broadcasting.default' => 'reverb']);
        require base_path('routes/channels.php');
        $gerente = $this->operador(User::ROLE_GERENTE);
        $otraPersona = $this->operador(User::ROLE_VENDEDOR);
        $this->actingAs($gerente)->get('/pulse')->assertForbidden();
        $this->postJson('/broadcasting/auth', [
            'socket_id' => '123.456', 'channel_name' => 'private-control.stock.'.$this->sede->id,
        ])->assertOk()->assertJsonStructure(['auth']);
        foreach (['control.stock.todo', 'control.stock.'.$this->otraSede->id, 'control.usuarios.'.$otraPersona->id] as $canal) {
            $this->postJson('/broadcasting/auth', ['socket_id' => '123.456', 'channel_name' => 'private-'.$canal])->assertForbidden();
        }
    }

    public function test_pulse_muestra_solicitudes_aunque_no_haya_eventos_lentos(): void
    {
        config(['pulse.enabled' => true]);
        $administrador = $this->operador(User::ROLE_SUPER_ADMIN);
        $clave = (string) $administrador->id;
        app(Storage::class)->store(collect([
            (new Entry(now()->subMinutes(5)->timestamp, 'user_request', $clave))->count(),
            (new Entry(now()->subHours(3)->timestamp, 'user_request', $clave))->count(),
        ]));

        $this->actingAs($administrador)->get('/pulse')->assertOk()->assertSee('Resumen de rendimiento');
        Livewire::test(\App\Livewire\Admin\RendimientoResumen::class)
            ->assertViewHas('solicitudes', 1)->assertViewHas('solicitudesLentas', 0)->assertViewHas('excepciones', 0)
            ->set('period', '6_hours')->assertViewHas('solicitudes', 2);
    }

    private function registrarSaldoCero(): void
    {
        \App\Models\Inventarios::create([
            'producto_id' => $this->producto->id, 'almacen_id' => $this->sede->id,
            'inventariable_type' => \App\Models\ConteoInventario::class, 'inventariable_id' => 1,
            'detalle' => 'Saldo registrado', 'cantidad_balance' => 0,
        ]);
    }

    private function operador(string $rol): User
    {
        return User::factory()->create(['activo' => true, 'rol' => $rol, 'almacen_id' => $this->sede->id]);
    }
}
