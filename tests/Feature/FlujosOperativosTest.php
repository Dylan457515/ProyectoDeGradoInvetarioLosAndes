<?php

namespace Tests\Feature;

use App\Livewire\Admin\Caja\TurnosCajaIndex;
use App\Livewire\Admin\Compras\CreateCompra;
use App\Livewire\Admin\Transferencias\CreateTransferencia;
use App\Livewire\Admin\Ventas\CreateVenta;
use App\Models\Almacenes;
use App\Models\Categorias;
use App\Models\Clientes;
use App\Models\Compras;
use App\Models\ConteoInventario;
use App\Models\Identidades;
use App\Models\Inventarios;
use App\Models\OrdenesCompra;
use App\Models\Productos;
use App\Models\Proveedores;
use App\Models\Transferencias;
use App\Models\TurnosCaja;
use App\Models\User;
use App\Models\Ventas;
use App\Services\Kardex;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class FlujosOperativosTest extends TestCase
{
    use RefreshDatabase;

    private Almacenes $almacen;
    private Almacenes $otraSede;
    private Productos $producto;
    private Proveedores $proveedor;
    private Clientes $cliente;

    protected function setUp(): void
    {
        parent::setUp();
        $this->almacen = Almacenes::create(['nombre' => 'Sede Central', 'ubicacion' => 'El Alto']);
        $this->otraSede = Almacenes::create(['nombre' => 'Otra Sede', 'ubicacion' => 'El Alto']);
        $categoria = Categorias::create(['nombre' => 'Papelería']);
        $this->producto = Productos::create(['nombre' => 'Cuaderno', 'precio' => 15, 'categoria_id' => $categoria->id, 'sku' => 'QA-01']);
        $identidad = Identidades::create(['nombre' => 'CI']);
        $this->proveedor = Proveedores::create(['nombre' => 'Proveedor QA', 'numero_documento' => '1', 'identidad_id' => $identidad->id]);
        $this->cliente = Clientes::create(['nombre' => 'Cliente QA', 'numero_documento' => '1', 'identidad_id' => $identidad->id]);
    }

    public function test_conteo_exige_confirmacion_y_rechaza_un_saldo_desactualizado(): void
    {
        $gerente = $this->usuario(User::ROLE_GERENTE);
        $datos = ['almacen_id' => $this->almacen->id, 'motivo' => 'Conteo de cierre',
            'lineas' => [['producto_id' => $this->producto->id, 'cantidad' => 8, 'costo' => 4]]];
        $this->actingAs($this->usuario(User::ROLE_BODEGUERO));
        $this->get(route('admin.conteos.index'))->assertOk()->assertSee('Registrar conteo físico');
        $this->post(route('admin.conteos.store'), [...$datos, 'almacen_id' => $this->otraSede->id])->assertForbidden();
        $this->post(route('admin.conteos.store'), $datos)->assertRedirect();
        $conteo = ConteoInventario::latest('id')->firstOrFail();
        $this->get(route('admin.conteos.show', $conteo))->assertOk()->assertSee('Conteo de cierre');
        $this->post(route('admin.conteos.resolver', $conteo), ['decision' => 'aprobado'])->assertForbidden();
        $this->actingAs($gerente)->post(route('admin.conteos.resolver', $conteo), ['decision' => 'aprobado'])
            ->assertRedirect(route('password.confirm'))->assertSessionHas('url.intended', route('admin.conteos.show', $conteo));

        $this->post(route('admin.conteos.store'), $datos)->assertRedirect();
        $segundo = ConteoInventario::latest('id')->firstOrFail();
        $this->withSession(['auth.password_confirmed_at' => now()->timestamp])
            ->post(route('admin.conteos.resolver', $conteo), ['decision' => 'aprobado'])->assertSessionHasNoErrors();
        $this->assertSame('aprobado', $conteo->fresh()->estado);
        $this->assertEquals(32, $this->saldo()->total_balance);
        $this->post(route('admin.conteos.resolver', $segundo), ['decision' => 'aprobado'])->assertSessionHasErrors('decision');
        $this->assertSame('pendiente', $segundo->fresh()->estado);
        $this->assertEquals(8, $this->saldo()->cantidad_balance);
    }

    public function test_orden_emite_recibe_por_partes_y_rechaza_excedentes_y_comprobantes_repetidos(): void
    {
        $this->actingAs($this->usuario(User::ROLE_COMPRADOR));
        $this->get(route('admin.ordenes.index', ['producto_id' => $this->producto->id, 'cantidad' => 12]))
            ->assertOk()->assertSee('value="12"', false);
        $this->post(route('admin.ordenes.store'), [
            'almacen_id' => $this->almacen->id, 'proveedor_id' => $this->proveedor->id,
            'lineas' => [['producto_id' => $this->producto->id, 'cantidad' => 12, 'precio' => 4]],
        ])->assertSessionHasNoErrors();
        $orden = OrdenesCompra::firstOrFail();
        $linea = DB::table('orden_compra_lineas')->first();
        $this->get(route('admin.ordenes.show', $orden))->assertOk()->assertSee('Proveedor QA')
            ->assertSee('name="solicitud"', false)->assertDontSee('name="correlativo"', false);

        $datos = [
            'tipo_comprobante' => 1, 'solicitud' => (string) \Illuminate\Support\Str::uuid(),
            'referencia_proveedor' => 'fact-042', 'serie' => 'IGNORADA', 'correlativo' => 777,
            'fecha' => now()->toDateString(), 'lineas' => [$linea->id => 5],
        ];
        $ruta = route('admin.ordenes.recibir', $orden);
        $this->post($ruta, $datos)->assertSessionHasNoErrors();
        $this->assertSame('parcial', $orden->fresh()->estado);
        $this->assertEquals(5, $this->saldo()->cantidad_balance);
        $this->assertDatabaseHas('compras', ['serie' => 'C001', 'correlativo' => 1, 'referencia_proveedor' => 'FACT-042']);
        $this->post($ruta, $datos)->assertSessionHasNoErrors();
        Livewire::test(CreateCompra::class)
            ->set('almacen_id', $this->almacen->id)->set('proveedor_id', $this->proveedor->id)
            ->set('referencia_proveedor', 'FACT-042')
            ->set('producto_id', $this->producto->id)->set('cantidad', 5)->set('precio', 4)
            ->call('addItem')->call('save')->assertHasErrors('referencia_proveedor');
        $this->assertEquals(5, $this->saldo()->cantidad_balance);
        $segunda = [...$datos, 'solicitud' => (string) \Illuminate\Support\Str::uuid(), 'referencia_proveedor' => null];
        $this->post($ruta, [...$segunda, 'lineas' => [$linea->id => 8]])->assertSessionHasErrors('lineas');
        $this->post($ruta, [...$segunda, 'lineas' => [$linea->id => 7]])->assertSessionHasNoErrors();
        $this->assertSame('recibida', $orden->fresh()->estado);
        $this->post($ruta, [...$segunda, 'lineas' => [$linea->id => 7]])->assertSessionHasNoErrors();
        $this->assertEquals(12, $this->saldo()->cantidad_balance);
        $this->assertEquals(48, $this->saldo()->total_balance);
        $this->assertSame(2, Compras::where('orden_compra_id', $orden->id)->count());
        $this->assertDatabaseHas('compras', ['serie' => 'C001', 'correlativo' => 2, 'referencia_proveedor' => null]);
    }

    public function test_guardar_dos_veces_un_comprobante_solo_mueve_el_inventario_una_vez(): void
    {
        $admin = $this->usuario(User::ROLE_SUPER_ADMIN);
        Compras::create([
            'tipo_comprobante' => 2, 'serie' => 'C001', 'correlativo' => 18, 'fecha' => now(), 'total' => 0,
            'almacen_id' => $this->almacen->id, 'proveedor_id' => $this->proveedor->id,
        ]);
        $compra = Livewire::actingAs($admin)->test(CreateCompra::class)
            ->set('almacen_id', $this->almacen->id)->set('proveedor_id', $this->proveedor->id)
            ->set('producto_id', $this->producto->id)->set('cantidad', 12)->set('precio', 4)->call('addItem');
        $compra->call('save')->assertRedirect(route('admin.compras.index'));
        $compra->call('save')->assertRedirect(route('admin.compras.index'));
        $this->assertSame(2, Compras::count());
        $this->assertDatabaseHas('compras', ['serie' => 'C001', 'correlativo' => 19]);
        $this->assertEquals(12, $this->saldo()->cantidad_balance);

        DB::table('ventas')->insert([
            'almacen_id' => $this->almacen->id, 'cliente_id' => $this->cliente->id,
            'tipo_comprobante' => 1, 'serie' => 'V001', 'correlativo' => 18, 'fecha' => now(), 'total' => 0,
        ]);
        $venta = Livewire::test(CreateVenta::class)
            ->set('almacen_id', $this->almacen->id)->set('cliente_id', $this->cliente->id)
            ->set('producto_id', $this->producto->id)->set('cantidad', 3)->set('precio', 8)->call('addItem');
        $venta->call('save')->assertRedirect(route('admin.ventas.index'));
        $venta->call('save')->assertRedirect(route('admin.ventas.index'));
        $this->assertSame(2, Ventas::count());
        $this->assertDatabaseHas('ventas', ['serie' => 'V001', 'correlativo' => 19, 'total' => 24]);
        $this->assertEquals(9, $this->saldo()->cantidad_balance);

        $transferencia = Livewire::test(CreateTransferencia::class)
            ->set('almacen_origen_id', $this->almacen->id)->set('almacen_destino_id', $this->otraSede->id)
            ->set('producto_id', $this->producto->id)->set('cantidad', 4)->call('addItem');
        $transferencia->call('save')->assertRedirect(route('admin.transferencias.index'));
        $transferencia->call('save')->assertRedirect(route('admin.transferencias.index'));
        $this->assertSame(1, Transferencias::count());
        $this->assertDatabaseHas('transferencias', ['serie' => 'TRF', 'correlativo' => 1]);
        $this->assertEquals(5, $this->saldo()->cantidad_balance);
        $this->assertEquals(4, app(Kardex::class)->ultimo($this->producto->id, $this->otraSede->id)->cantidad_balance);
    }

    public function test_venta_se_devuelve_con_costo_original_y_el_arqueo_usa_el_importe_neto(): void
    {
        $this->ponerStock(10);
        $gerente = $this->usuario(User::ROLE_GERENTE);
        $this->actingAs($gerente);
        Livewire::test(TurnosCajaIndex::class)->call('abrirTurno')->assertHasNoErrors();
        $turno = TurnosCaja::firstOrFail();
        Livewire::test(CreateVenta::class)
            ->set('cliente_id', $this->cliente->id)
            ->set('producto_id', $this->producto->id)->set('cantidad', 4)->set('precio', $this->producto->precio)
            ->call('addItem')->call('save')->assertHasNoErrors()->assertRedirect(route('admin.ventas.index'));
        $venta = Ventas::firstOrFail();
        $ruta = route('admin.reversiones.show', ['tipo' => 'ventas', 'id' => $venta->id]);
        $this->get($ruta)->assertOk()->assertSee('Confirmar identidad');
        $this->withSession(['auth.password_confirmed_at' => now()->timestamp]);
        $linea = $venta->detalles()->firstOrFail();
        $datos = ['operacion' => 'devolucion', 'motivo' => 'Mercadería devuelta', 'lineas' => [$linea->id => 2]];
        $this->post($ruta, $datos)->assertSessionHasNoErrors();
        $this->get($ruta)->assertOk()->assertSee('Con devoluciones parciales');
        $this->assertEquals(8, $this->saldo()->cantidad_balance);
        $this->assertEquals(8, $this->saldo()->total_entrada);
        $this->assertEquals(60, $venta->fresh()->total);
        $this->post($ruta, [...$datos, 'lineas' => [$linea->id => 3]])->assertSessionHasErrors('lineas');
        Livewire::test(TurnosCajaIndex::class)->set('monto_contado', 130)->call('cerrarTurno', $turno->id)->assertHasNoErrors();
        $this->assertEquals(130, $turno->fresh()->monto_esperado);
    }

    public function test_transferencias_y_caja_restringen_acciones_al_almacen_asignado(): void
    {
        $this->ponerStock(10);
        $this->actingAs($this->usuario(User::ROLE_BODEGUERO));
        Livewire::test(CreateTransferencia::class)
            ->set('almacen_origen_id', $this->otraSede->id)->set('producto_id', $this->producto->id)->assertForbidden();
        $this->actingAs($this->usuario(User::ROLE_VENDEDOR));
        Livewire::test(TurnosCajaIndex::class)->set('almacen_id', $this->otraSede->id)->call('abrirTurno')->assertForbidden();
        $this->assertSame(0, TurnosCaja::count());

        $cajero = $this->usuario(User::ROLE_VENDEDOR);
        $this->actingAs($cajero);
        Livewire::test(TurnosCajaIndex::class)->call('abrirTurno')->assertHasNoErrors();
        $turno = TurnosCaja::firstOrFail();
        $this->actingAs($this->usuario(User::ROLE_VENDEDOR));
        Livewire::test(TurnosCajaIndex::class)->set('monto_contado', 100)->call('cerrarTurno', $turno->id)->assertForbidden();
        $this->assertSame('abierto', $turno->fresh()->estado);
    }

    public function test_transferencia_reserva_el_stock_de_las_lineas_ya_agregadas(): void
    {
        $this->ponerStock(10);
        $this->actingAs($this->usuario(User::ROLE_BODEGUERO));

        Livewire::test(CreateTransferencia::class)
            ->set('almacen_destino_id', $this->otraSede->id)
            ->set('producto_id', $this->producto->id)->set('cantidad', 7)->call('addItem')
            ->assertCount('items', 1)
            ->set('producto_id', $this->producto->id)->assertSet('stock_disponible', 3)
            ->set('cantidad', 4)->call('addItem')->assertCount('items', 1)
            ->call('removeItem', 0)->assertSet('stock_disponible', 10);
    }

    public function test_comprobante_de_transferencia_muestra_sus_productos_y_respeta_el_almacen(): void
    {
        $this->ponerStock(10);
        $this->actingAs($this->usuario(User::ROLE_BODEGUERO));

        Livewire::test(CreateTransferencia::class)
            ->set('almacen_destino_id', $this->otraSede->id)
            ->set('producto_id', $this->producto->id)->set('cantidad', 3)->call('addItem')
            ->set('observacion', 'Reposición de prueba')->call('save')
            ->assertHasNoErrors()->assertRedirect(route('admin.transferencias.index'));

        $transferencia = Transferencias::sole();
        $ruta = route('admin.transferencias.show', $transferencia);
        $this->get($ruta)->assertOk()->assertSee('TRF-1')->assertSee('Sede Central')
            ->assertSee('Otra Sede')->assertSee('Cuaderno')->assertSee('Reposición de prueba')->assertSee('Bs. 45.00');

        $almacenAjeno = Almacenes::create(['nombre' => 'Tercera Sede', 'ubicacion' => 'El Alto']);
        $usuarioAjeno = User::factory()->create([
            'activo' => true, 'rol' => User::ROLE_BODEGUERO, 'almacen_id' => $almacenAjeno->id,
        ]);
        $this->actingAs($usuarioAjeno)->get($ruta)->assertForbidden();
    }

    public function test_anulacion_compra_conserva_original_y_no_se_puede_duplicar(): void
    {
        $this->actingAs($this->usuario(User::ROLE_COMPRADOR))
            ->withSession(['auth.password_confirmed_at' => now()->timestamp]);
        $compra = Compras::create([
            'tipo_comprobante' => 1, 'serie' => 'QA', 'correlativo' => 1, 'fecha' => now(),
            'proveedor_id' => $this->proveedor->id, 'almacen_id' => $this->almacen->id, 'total' => 28,
        ]);
        $compra->detalles()->create(['producto_id' => $this->producto->id, 'cantidad' => 7, 'precio' => 4, 'subtotal' => 28]);
        DB::transaction(fn () => app(Kardex::class)->registrar($compra, $this->producto->id, $this->almacen->id, 7, 4, 'Compra QA'));
        $ruta = route('admin.reversiones.show', ['tipo' => 'compras', 'id' => $compra->id]);
        $datos = ['operacion' => 'anulacion', 'motivo' => 'Entrega cancelada'];
        $this->post($ruta, $datos)->assertSessionHasNoErrors();
        $this->assertEquals(0, $this->saldo()->cantidad_balance);
        $this->assertEquals(0, $this->saldo()->total_balance);
        $this->assertEquals(28, $compra->fresh()->total);
        $this->get($ruta)->assertOk()->assertSee('Revertido en su totalidad');
        $this->post($ruta, $datos)->assertSessionHasErrors('lineas');
        $this->assertDatabaseCount('reversiones', 1);
    }

    public function test_turnstile_se_activa_despues_del_primer_fallo_y_verifica_host_y_accion(): void
    {
        config(['control.captcha' => ['site' => 'site-qa', 'secret' => 'secret-qa', 'hostname' => 'control.test', 'desde_fallos' => 1]]);
        $usuario = $this->usuario(User::ROLE_VENDEDOR);
        $datos = ['email' => $usuario->email, 'password' => 'password'];
        $this->get('/login')->assertOk()->assertDontSee('cf-turnstile');
        $this->from('/login')->post('/login', [...$datos, 'password' => 'incorrecta'])->assertRedirect('/login');
        $this->get('/login')->assertOk()->assertSee('data-sitekey="site-qa"', false);
        $this->postJson('/login', $datos)->assertUnprocessable();
        Http::fakeSequence()
            ->push(['success' => true, 'action' => 'control_login', 'hostname' => 'otro.test'])
            ->push(['success' => false, 'error-codes' => ['invalid-input-secret']])
            ->push(['success' => true, 'action' => 'control_login', 'hostname' => 'control.test']);
        $this->postJson('/login', [...$datos, 'cf-turnstile-response' => 'token-1'])->assertUnprocessable();
        $this->assertDatabaseMissing('estado_integraciones', ['servicio' => 'captcha']);
        $this->postJson('/login', [...$datos, 'cf-turnstile-response' => 'token-3'])->assertUnprocessable();
        $this->assertDatabaseHas('estado_integraciones', ['servicio' => 'captcha', 'conectado' => false]);
        $this->postJson('/login', [...$datos, 'cf-turnstile-response' => 'token-2'])->assertSuccessful();
        $this->assertDatabaseHas('estado_integraciones', ['servicio' => 'captcha', 'conectado' => true]);
        $this->assertAuthenticatedAs($usuario);
    }

    private function usuario(string $rol): User
    {
        return User::factory()->create(['activo' => true, 'rol' => $rol, 'almacen_id' => $this->almacen->id]);
    }

    public function test_el_borrador_de_orden_atrasada_usa_el_saldo_real_y_no_envia_los_datos_a_gemini(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 24)->setTime(10, 0));
        $comprador = $this->usuario(User::ROLE_COMPRADOR);
        $this->actingAs($comprador);
        $this->post(route('admin.ordenes.store'), [
            'almacen_id' => $this->almacen->id, 'proveedor_id' => $this->proveedor->id,
            'fecha_entrega_prevista' => '2026-11-26',
            'lineas' => [['producto_id' => $this->producto->id, 'cantidad' => 7, 'precio' => 3]],
        ])->assertRedirect();
        $vigente = OrdenesCompra::where('fecha_entrega_prevista', '2026-11-26')->sole();
        $vencida = $this->ordenConSaldo($this->almacen, 62, '2026-11-20');
        $ajena = $this->ordenConSaldo($this->otraSede, 65, '2026-11-20');
        config(['services.gemini.enabled' => true, 'services.gemini.key' => 'clave-de-prueba']);
        Http::preventStrayRequests();
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [['content' => ['parts' => [['text' => 'Por favor, confirmen la fecha actualizada y la posibilidad de una entrega parcial.']]]]],
        ])]);

        $this->get(route('admin.ordenes.index'))->assertOk()->assertSee('Atrasada')->assertDontSee('OC-65');
        $this->get(route('admin.ordenes.show', $vencida))->assertOk()->assertSee('Generar borrador de seguimiento');
        $this->get(route('admin.ordenes.show', $vigente))->assertOk()->assertDontSee('Generar borrador de seguimiento');
        $this->post(route('admin.ordenes.seguimiento', $vigente))->assertRedirect(route('admin.ordenes.show', $vigente));
        $this->post(route('admin.ordenes.seguimiento', $ajena))->assertForbidden();
        Http::assertNothingSent();

        $this->post(route('admin.ordenes.seguimiento', $vencida))->assertOk()
            ->assertSee('Asunto: Seguimiento de la orden OC-62')->assertSee('Cuaderno (QA-01) · 5 pendientes')
            ->assertSee('Por favor, confirmen la fecha actualizada')->assertSee('Redacción asistida por Gemini.');
        Http::assertSentCount(1);
        Http::assertSent(fn ($solicitud) => !str_contains($solicitud->body(), 'OC-62')
            && !str_contains($solicitud->body(), 'QA-01') && !str_contains($solicitud->body(), 'Proveedor QA')
            && !str_contains($solicitud->body(), '20/11/2026'));
        $this->assertDatabaseCount('compras', 0);
    }

    public function test_resumen_semanal_separa_periodo_y_corte_respeta_sede_y_funciona_sin_gemini(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 24)->setTime(10, 0));
        $gerente = $this->usuario(User::ROLE_GERENTE);
        $this->ordenConSaldo($this->almacen, 80, '2026-11-20');
        $this->ordenConSaldo($this->otraSede, 81, '2026-11-20');
        $this->ordenConSaldo($this->almacen, 82, '2026-11-24');
        foreach ([$this->almacen, $this->otraSede] as $sede) {
            ConteoInventario::create(['almacen_id' => $sede->id, 'user_id' => $gerente->id,
                'estado' => 'pendiente', 'motivo' => 'Revisión de prueba']);
        }
        foreach (['2026-11-17', '2026-11-20', '2026-11-23'] as $fecha) {
            Inventarios::forceCreate([
                'producto_id' => $this->producto->id, 'almacen_id' => $this->almacen->id,
                'inventariable_id' => 1, 'inventariable_type' => Ventas::class, 'detalle' => 'Prueba',
                'cantidad_entrada' => 0, 'costo_entrada' => 0, 'total_entrada' => 0,
                'cantidad_salida' => 3, 'costo_salida' => 0, 'total_salida' => 0,
                'cantidad_balance' => 0, 'costo_balance' => 0, 'total_balance' => 0, 'created_at' => $fecha,
            ]);
        }
        config(['services.gemini.enabled' => true, 'services.gemini.key' => 'clave-de-prueba']);
        Http::preventStrayRequests();
        Http::fake(['generativelanguage.googleapis.com/*' => Http::sequence()
            ->push(['candidates' => [['content' => ['parts' => [['text' => 'Revisa primero las posiciones agotadas y verifica las órdenes con retraso.']]]]]])
            ->push([], 503)
            ->push([], 503)]);

        $ruta = route('admin.reportes.semanal.redactar');
        $this->actingAs($this->usuario(User::ROLE_VENDEDOR))->post($ruta)->assertForbidden();
        $this->actingAs($gerente)->post($ruta, ['almacen_id' => $this->otraSede->id])->assertForbidden();
        $this->get(route('admin.reportes.semanal'))->assertOk()->assertSee('Semana cerrada del 16/11/2026 al 22/11/2026');
        Http::assertNothingSent();
        $this->post($ruta)->assertOk()->assertSee('Posiciones que llegaron a cero durante la semana: 1.')
            ->assertSee('Conteos pendientes de revisión: 1.')->assertSee('Órdenes atrasadas: 1.')
            ->assertSee('Unidades pendientes en líneas atrasadas: 5.')->assertSee('Redacción asistida por Gemini.')
            ->assertDontSee('Otra Sede');
        Http::assertSent(function ($solicitud) {
            $indicaciones = $solicitud['contents'][0]['parts'][0]['text'];

            return !preg_match('/[0-9]/', $indicaciones)
                && !str_contains($indicaciones, 'Sede Central') && str_contains($indicaciones, 'quiebres de stock');
        });

        ConteoInventario::where('almacen_id', $this->almacen->id)->update(['estado' => 'aprobado']);
        $this->post($ruta)->assertOk()->assertSee('Conteos pendientes de revisión: 0.')
            ->assertSee('Redacción con la plantilla del sistema.');
    }

    private function ordenConSaldo(Almacenes $sede, int $numero, string $entrega): OrdenesCompra
    {
        $orden = OrdenesCompra::create(['almacen_id' => $sede->id, 'proveedor_id' => $this->proveedor->id,
            'tipo_comprobante' => 1, 'serie' => 'OC', 'correlativo' => $numero,
            'fecha' => now()->subWeek(), 'fecha_entrega_prevista' => $entrega, 'estado' => 'parcial', 'total' => 21]);
        DB::table('orden_compra_lineas')->insert([
            'orden_id' => $orden->id, 'producto_id' => $this->producto->id, 'cantidad' => 7, 'recibida' => 2, 'precio' => 3,
        ]);

        return $orden;
    }

    private function ponerStock(int $cantidad): void
    {
        $conteo = ConteoInventario::create([
            'almacen_id' => $this->almacen->id, 'user_id' => $this->usuario(User::ROLE_GERENTE)->id,
            'estado' => 'aprobado', 'motivo' => 'Existencias de prueba',
        ]);
        DB::transaction(fn () => app(Kardex::class)->registrar($conteo, $this->producto->id, $this->almacen->id, $cantidad, 4, 'Prueba'));
    }

    private function saldo()
    {
        return app(Kardex::class)->ultimo($this->producto->id, $this->almacen->id);
    }
}
