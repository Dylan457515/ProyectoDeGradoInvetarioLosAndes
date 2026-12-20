<?php

namespace Tests\Feature;

use App\Models\Almacenes;
use App\Models\Categorias;
use App\Models\ConteoInventario;
use App\Models\Identidades;
use App\Models\OrdenesCompra;
use App\Models\Productos;
use App\Models\Proveedores;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ResumenInicioTest extends TestCase
{
    use RefreshDatabase;

    public function test_el_inicio_consolida_las_sedes_y_filtra_los_pendientes_al_seleccionar_una(): void
    {
        $admin = User::factory()->create(['rol' => User::ROLE_SUPER_ADMIN]);
        $norte = Almacenes::create(['nombre' => 'Sucursal Norte']);
        $sur = Almacenes::create(['nombre' => 'Sucursal Sur']);
        $producto = Productos::create(['nombre' => 'Pegamento de prueba', 'precio' => 4, 'sku' => 'PEG',
            'categoria_id' => Categorias::create(['nombre' => 'Papelería'])->id]);
        $proveedor = Proveedores::create(['nombre' => 'Proveedor QA', 'numero_documento' => '1',
            'identidad_id' => Identidades::create(['nombre' => 'NIT'])->id]);

        $zona = DB::table('zonas_almacen')->insertGetId(['almacen_id' => $norte->id, 'nombre' => 'Estante de adhesivos',
            'tipo' => 'Estantes', 'capacidad' => 10]);
        DB::table('zonas_almacen')->insert(['almacen_id' => $sur->id, 'nombre' => 'Piso Sur',
            'tipo' => 'Pallets', 'capacidad' => 15]);
        DB::table('reservas_zona')->insert(['zona_id' => $zona, 'posiciones' => 2, 'motivo' => 'Recepción']);
        $lote = DB::table('lotes_almacen')->insertGetId(['almacen_id' => $norte->id, 'zona_id' => $zona,
            'producto_id' => $producto->id, 'codigo' => 'A-104', 'vence' => today()->addDays(4)->toDateString(),
            'cantidad' => 20, 'unidades_por_posicion' => 10]);

        $conteo = ConteoInventario::create(['almacen_id' => $sur->id, 'user_id' => $admin->id,
            'estado' => 'pendiente', 'motivo' => 'Revisión']);
        $orden = OrdenesCompra::create(['almacen_id' => $sur->id, 'proveedor_id' => $proveedor->id, 'tipo_comprobante' => 1,
            'serie' => 'OC', 'correlativo' => 1, 'fecha' => now()->subDays(10), 'total' => 40,
            'fecha_entrega_prevista' => today()->subDay(), 'estado' => 'emitida']);
        DB::table('orden_compra_lineas')->insert(['orden_id' => $orden->id, 'producto_id' => $producto->id,
            'cantidad' => 10, 'precio' => 4]);

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()
            ->assertSee('Ocupación por almacén')->assertSee('6 libres de 10')->assertSee('15 libres de 15')
            ->assertSee('Orden atrasada')->assertSee('Conteo #'.$conteo->id)->assertSee('A-104')
            ->assertSee('<section aria-label="Resumen comercial"', false)->assertSee('Compras netas del mes')
            ->assertSee('Proyección de demanda')->assertSee('Revisar sugerencias')
            ->assertSeeInOrder(['aria-label="Resumen comercial"', 'aria-label="Indicadores operativos"', 'fa-triangle-exclamation fa-fw'], false);

        $this->withSession(['sucursal_activa_id' => $norte->id])->get(route('admin.dashboard'))->assertOk()
            ->assertSee('Ocupación por zona')->assertSee('Estante de adhesivos')->assertSee('A-104')
            ->assertDontSee('Piso Sur')->assertDontSee('Conteo #'.$conteo->id)->assertDontSee('Entrega prevista');
        $this->get(route('admin.espacio.index', ['sede' => $norte->id, 'lote' => $lote]))->assertOk()
            ->assertSee('id="lote-'.$lote.'"', false)->assertSee('A-104');

        $vendedor = User::factory()->create(['rol' => User::ROLE_VENDEDOR, 'almacen_id' => $norte->id]);
        $this->actingAs($vendedor)->get(route('admin.dashboard'))->assertOk()
            ->assertDontSee('Ocupación por zona')->assertDontSee('A-104')->assertDontSee('Pendientes de hoy');
    }
}
