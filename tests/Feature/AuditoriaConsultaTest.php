<?php

namespace Tests\Feature;

use App\Livewire\Admin\Auditoria\AuditoriaIndex;
use App\Models\Almacenes;
use App\Models\Categorias;
use App\Models\Clientes;
use App\Models\Compras;
use App\Models\Identidades;
use App\Models\OrdenesCompra;
use App\Models\Productos;
use App\Models\Proveedores;
use App\Models\Reversion;
use App\Models\User;
use App\Models\Ventas;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class AuditoriaConsultaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.connections.auditoria' => config('database.connections.sqlite')]);
        DB::purge('auditoria');
        Schema::connection('auditoria')->create('registro_auditoria', function (Blueprint $table) {
            $table->id();
            $table->uuid('evento_uuid');
            $table->unsignedBigInteger('almacen_id')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('tipo_evento');
            $table->string('modulo_afectado');
            $table->unsignedBigInteger('id_registro_afectado');
            $table->json('valores_anteriores')->nullable();
            $table->json('valores_nuevos')->nullable();
            $table->string('origen');
            $table->string('direccion_ip')->nullable();
            $table->string('agente_usuario')->nullable();
            $table->dateTime('created_at');
        });
    }

    public function test_la_bitacora_filtra_y_solo_muestra_campos_modificados_permitidos(): void
    {
        $auditor = User::factory()->create(['rol' => User::ROLE_AUDITOR]);
        $this->evento('users', 20, ['rol' => 'gerente', 'email' => 'mismo@gmail.com', 'password' => 'valor-reservado'],
            ['rol' => 'vendedor', 'email' => 'mismo@gmail.com', 'password' => 'otro-valor-reservado'], user: $auditor->id);
        $this->evento('ventas', 413, ['serie' => 'SIM-V', 'correlativo' => 413], fecha: '2026-11-25 03:59:59');
        $this->evento('ventas', 414, ['serie' => 'SIM-V', 'correlativo' => 414], fecha: '2026-11-26 04:00:00');

        $this->actingAs($auditor);
        Livewire::test(AuditoriaIndex::class)
            ->set('desde', '2026-11-25')->set('hasta', '2026-11-25')
            ->assertDontSee('#413')->assertDontSee('#414')
            ->set('usuario', '#'.$auditor->id)->set('tipo_evento', 'cambios_permisos')
            ->assertSee($auditor->name)->assertSee('25/11/2026 00:00:00')
            ->assertSee('Cambio de permisos o acceso')->assertDontSee('#413')->assertDontSee('#414')
            ->call('verDetalle', 1)->assertSee('Antes')->assertSee('Después')
            ->assertSee('gerente')->assertSee('vendedor')->assertDontSee('mismo@gmail.com')
            ->assertDontSee('valor-reservado')->assertDontSee('otro-valor-reservado');
    }

    public function test_el_refresco_muestra_eventos_nuevos_y_respeta_el_filtro_y_el_detalle_abierto(): void
    {
        $this->actingAs(User::factory()->create(['rol' => User::ROLE_AUDITOR]));
        $this->evento('ventas', 41, despues: ['correlativo' => 41]);
        $bitacora = Livewire::test(AuditoriaIndex::class)->set('modulo', 'ventas')->assertSee('1 evento');

        $this->evento('ventas', 42, despues: ['correlativo' => 42]);
        $this->evento('compras', 47, despues: ['correlativo' => 47]);
        $bitacora->call('refrescar')->assertSee('2 eventos')->assertSee('#42')->assertDontSee('#47');

        $bitacora->call('verDetalle', 1)->call('refrescar')->assertSet('mostrarModal', true)
            ->assertSet('registroId', 1)->assertSee('Cambios del evento #1');
    }

    public function test_solo_el_detalle_de_inicio_de_sesion_muestra_el_dispositivo(): void
    {
        $auditor = User::factory()->create(['rol' => User::ROLE_AUDITOR]);
        $this->evento('autenticacion', $auditor->id, user: $auditor->id);
        $this->evento('autenticacion', $auditor->id, user: $auditor->id);
        $this->evento('productos', 1, despues: ['precio' => 12]);
        $tabla = DB::connection('auditoria')->table('registro_auditoria');
        (clone $tabla)->whereIn('id', [1, 2])->update(['tipo_evento' => 'login']);
        (clone $tabla)->where('id', 1)->update([
            'agente_usuario' => 'Mozilla/5.0 (Linux; Android 13) AppleWebKit/537.36 Chrome/131.0.0.0 Mobile Safari/537.36',
        ]);

        $this->actingAs($auditor);
        Livewire::test(AuditoriaIndex::class)->assertDontSee('Celular · Android · Chrome')
            ->call('verDetalle', 1)->assertSee('Dispositivo')->assertSee('Celular · Android · Chrome')
            ->call('verDetalle', 2)->assertSee('Sin información de dispositivo')
            ->call('verDetalle', 3)->assertDontSee('Sin información de dispositivo');
    }

    public function test_el_detalle_de_auditoria_muestra_el_nombre_junto_al_id_de_la_categoria(): void
    {
        $this->actingAs(User::factory()->create(['rol' => User::ROLE_AUDITOR]));
        $anterior = Categorias::create(['nombre' => 'Papelería']);
        $nueva = Categorias::create(['nombre' => 'Material de oficina']);
        $this->evento('productos', 28, ['categoria_id' => (string) $anterior->id], ['categoria_id' => $nueva->id]);
        $this->evento('categorias', 34, ['categoria_padre_id' => 999], ['categoria_padre_id' => $nueva->id]);

        Livewire::test(AuditoriaIndex::class)->call('verDetalle', 1)
            ->assertSee('Categoría')
            ->assertSee("Papelería (#{$anterior->id})")
            ->assertSee("Material de oficina (#{$nueva->id})")
            ->call('verDetalle', 2)
            ->assertSee('Categoría superior')
            ->assertSee('Categoría #999')
            ->assertSee("Material de oficina (#{$nueva->id})");
    }

    public function test_la_bitacora_muestra_nombres_y_folios_de_registros_relacionados(): void
    {
        $auditor = User::factory()->create(['rol' => User::ROLE_AUDITOR, 'name' => 'Alicia Auditora']);
        $sede = Almacenes::create(['nombre' => 'Depósito Norte', 'ubicacion' => 'El Alto']);
        $destino = Almacenes::create(['nombre' => 'Depósito Sur', 'ubicacion' => 'El Alto']);
        $identidad = Identidades::create(['nombre' => 'Cédula de identidad']);
        $proveedor = Proveedores::create(['nombre' => 'Distribuidora Andina', 'identidad_id' => $identidad->id, 'numero_documento' => '1']);
        $cliente = Clientes::create(['nombre' => 'Ana Salas', 'identidad_id' => $identidad->id, 'numero_documento' => '2']);
        $categoria = Categorias::create(['nombre' => 'Material de oficina']);
        $producto = Productos::create(['nombre' => 'Agenda', 'categoria_id' => $categoria->id, 'precio' => 5]);
        $datos = ['tipo_comprobante' => 1, 'correlativo' => 42, 'fecha' => now(), 'total' => 5];
        $orden = OrdenesCompra::create($datos + ['serie' => 'OC', 'proveedor_id' => $proveedor->id]);
        $compra = Compras::create($datos + ['serie' => 'C', 'proveedor_id' => $proveedor->id, 'almacen_id' => $sede->id]);
        $venta = Ventas::create($datos + ['serie' => 'V', 'cliente_id' => $cliente->id, 'almacen_id' => $sede->id]);
        $this->assertSame($compra->id, $venta->id);

        $this->evento('compras', 80, despues: [
            'almacen_id' => $sede->id, 'proveedor_id' => $proveedor->id, 'orden_compra_id' => $orden->id,
        ]);
        $this->evento('transferencias', 81, despues: [
            'almacen_origen_id' => $sede->id, 'almacen_destino_id' => $destino->id, 'producto_id' => $producto->id,
        ]);
        $this->evento('ventas', 82, antes: ['cliente_id' => 999], despues: ['cliente_id' => $cliente->id]);
        $this->evento('clientes', 83, despues: ['identidad_id' => $identidad->id, 'user_id' => $auditor->id]);
        $this->evento('detalles_productos', 84,
            ['detalles_id' => $compra->id, 'detalles_type' => Compras::class],
            ['detalles_id' => $venta->id, 'detalles_type' => Ventas::class]);

        $this->actingAs($auditor);
        Livewire::test(AuditoriaIndex::class)
            ->call('verDetalle', 1)->assertSee("Depósito Norte (#{$sede->id})")
            ->assertSee("Distribuidora Andina (#{$proveedor->id})")->assertSee("OC-42 (#{$orden->id})")
            ->call('verDetalle', 2)->assertSee('Almacén de origen')->assertSee("Depósito Norte (#{$sede->id})")
            ->assertSee('Almacén de destino')->assertSee("Depósito Sur (#{$destino->id})")->assertSee("Agenda (#{$producto->id})")
            ->call('verDetalle', 3)->assertSee('Cliente #999')->assertSee("Ana Salas (#{$cliente->id})")
            ->call('verDetalle', 4)->assertSee("Cédula de identidad (#{$identidad->id})")->assertSee("Alicia Auditora (#{$auditor->id})")
            ->call('verDetalle', 5)->assertSee("C-42 (#{$compra->id})")->assertSee("V-42 (#{$venta->id})");
    }

    public function test_el_historial_y_la_exportacion_comparten_el_alcance_del_almacen(): void
    {
        $sede = Almacenes::create(['nombre' => 'Sede QA', 'ubicacion' => 'El Alto']);
        $auditor = User::factory()->create(['rol' => User::ROLE_AUDITOR, 'almacen_id' => $sede->id]);
        $this->evento('ventas', 53, null, ['serie' => 'SIM-V', 'correlativo' => 53]);
        $this->evento('inventarios', 601, null, [
            'inventariable_type' => Ventas::class, 'inventariable_id' => 53,
        ]);
        $this->evento('reversiones', 10, null, [
            'documento_type' => Ventas::class, 'documento_id' => 53, 'tipo' => 'anulacion',
        ]);
        $this->evento('reversion_lineas', 99, null, ['reversion_id' => 10]);
        $this->evento('inventarios', 602, null, ['inventariable_type' => Reversion::class, 'inventariable_id' => 10]);
        $this->evento('inventarios', 603, null, [
            'inventariable_type' => Ventas::class, 'inventariable_id' => 53,
        ], sede: 2);
        $this->evento('ventas', 54, null, ['serie' => 'SIM-V', 'correlativo' => 54], sede: 2);

        $ruta = route('admin.auditoria.historial', ['ventas', 53]);
        $exportar = route('admin.auditoria.exportar');
        $this->actingAs($auditor)->get($ruta)->assertOk()->assertSee('Ventas · SIM-V-53')->assertSee('Sede QA')->assertSee('#601')
            ->assertSee('#602')->assertSee('#99')->assertSee('Anulación')->assertDontSee('#603');
        $this->get(route('admin.auditoria.historial', ['ventas', 54]))->assertNotFound();
        Livewire::test(AuditoriaIndex::class)->set('comprobante', 'SIM-V-53')
            ->assertSee('#601')->assertSee('#602')->assertDontSee('#603')->assertDontSee('#54');

        $datos = ['formato' => 'xlsx', 'comprobante' => 'SIM-V-53'];
        $this->postJson($exportar, $datos)->assertStatus(423);
        $this->withSession(['auth.password_confirmed_at' => now()->timestamp])
            ->post($exportar, $datos)->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->assertDatabaseHas('auditoria_pendiente', [
            'tipo_evento' => 'exportacion', 'modulo_afectado' => 'auditoria', 'user_id' => $auditor->id, 'almacen_id' => 1,
        ]);
        $evento = DB::table('auditoria_pendiente')->where('tipo_evento', 'exportacion')->sole();
        $this->assertSame(5, json_decode($evento->valores_nuevos, true)['cantidad_eventos']);
        $this->actingAs(User::factory()->create(['rol' => User::ROLE_VENDEDOR]))->post($exportar, $datos)->assertForbidden();
    }

    private function evento(string $modulo, int $id, ?array $antes = null, ?array $despues = null, int $sede = 1,
        ?int $user = null, string $fecha = '2026-11-25 04:00:00'): void
    {
        DB::connection('auditoria')->table('registro_auditoria')->insert([
            'evento_uuid' => Str::uuid(), 'almacen_id' => $sede, 'user_id' => $user, 'modulo_afectado' => $modulo,
            'id_registro_afectado' => $id, 'tipo_evento' => $antes && $despues ? 'actualizacion' : ($despues ? 'creacion' : 'eliminacion'),
            'valores_anteriores' => $antes ? json_encode($antes) : null, 'valores_nuevos' => $despues ? json_encode($despues) : null,
            'origen' => 'aplicacion', 'created_at' => $fecha,
        ]);
    }
}

