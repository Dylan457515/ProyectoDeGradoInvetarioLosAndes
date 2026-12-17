<?php

namespace Tests\Feature;

use App\Models\Almacenes;
use App\Models\Categorias;
use App\Models\Compras;
use App\Models\Identidades;
use App\Models\Inventarios;
use App\Models\OrdenesCompra;
use App\Models\Productos;
use App\Models\Proveedores;
use App\Models\User;
use App\Models\Ventas;
use App\Services\AvisosOperativos;
use App\Services\HistorialPronosticos;
use App\Services\ReposicionInventario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class InventarioInteligenteTest extends TestCase
{
    use RefreshDatabase;

    private function almacen(string $nombre): Almacenes
    {
        return Almacenes::create(['nombre' => $nombre, 'ubicacion' => 'El Alto']);
    }

    private function producto(): Productos
    {
        return Productos::create(['nombre' => 'Producto privado', 'precio' => 15,
            'categoria_id' => Categorias::create(['nombre' => 'Prueba'])->id, 'sku' => 'P-01', 'stock_minimo' => 5]);
    }

    private function movimiento(Almacenes $almacen, Productos $producto, string $fecha, int $saldo, int $venta = 0): void
    {
        Inventarios::forceCreate([
            'producto_id' => $producto->id, 'almacen_id' => $almacen->id, 'inventariable_id' => 1,
            'inventariable_type' => $venta ? (new Ventas)->getMorphClass() : (new Compras)->getMorphClass(),
            'detalle' => 'Prueba', 'cantidad_entrada' => 0, 'costo_entrada' => 0, 'total_entrada' => 0,
            'cantidad_salida' => $venta, 'costo_salida' => 0, 'total_salida' => 0, 'cantidad_balance' => $saldo,
            'costo_balance' => 0, 'total_balance' => 0, 'created_at' => $fecha,
        ]);
    }

    public function test_chat_y_ayuda_fueron_retirados_del_panel(): void
    {
        $admin = User::factory()->create(['rol' => User::ROLE_SUPER_ADMIN]);
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()
            ->assertSee('<title>Inicio |', false)->assertDontSee('Dashboard')
            ->assertDontSee('id="abrir-asistente"', false)->assertDontSee('Ayuda para tu trabajo');
        $this->postJson('/admin/asistente', ['mensaje' => 'ayuda'])->assertNotFound();
    }

    public function test_el_panel_sugiere_tres_productos_con_historial_y_prioriza_el_riesgo(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 24)->startOfDay());
        $sede = $this->almacen('Mostrador');
        $categoria = Categorias::create(['nombre' => 'Papelería']);
        $productos = collect([4, 20, 40, 60, 0])->map(function (int $volumen, int $indice) use ($sede, $categoria) {
            $producto = Productos::create(['nombre' => 'Artículo '.$indice, 'precio' => 15,
                'categoria_id' => $categoria->id, 'sku' => 'ART-'.$indice]);
            if ($volumen > 0) {
                foreach (['2026-08-10', '2026-09-10', '2026-10-10'] as $fecha) {
                    $this->movimiento($sede, $producto, $fecha, $indice === 0 ? 0 : 500, $volumen);
                }
            }

            return $producto;
        });

        $this->actingAs(User::factory()->create(['rol' => User::ROLE_SUPER_ADMIN]))
            ->get(route('admin.dashboard'))->assertOk()->assertSee('Producto para comparar')->assertSee('Selección sugerida')
            ->assertViewHas('productosIniciales', [$productos[0]->id, $productos[3]->id, $productos[2]->id]);
    }

    public function test_riesgo_y_traslado_conservan_el_stock_de_origen_y_reutilizan_el_flujo_de_avisos(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 24)->startOfDay());
        $a = $this->almacen('Mostrador');
        $b = $this->almacen('Depósito');
        $producto = $this->producto();
        $usuario = User::factory()->create(['rol' => User::ROLE_BODEGUERO, 'almacen_id' => $a->id]);
        $this->movimiento($a, $producto, '2026-11-23', 2);
        $this->movimiento($b, $producto, '2026-11-23', 100);
        foreach (['2026-08-10', '2026-09-10', '2026-10-10'] as $fecha) {
            foreach ([$a, $b] as $almacen) {
                $this->movimiento($almacen, $producto, $fecha, $almacen->is($a) ? 2 : 100, 50);
            }
        }

        $reponer = app(ReposicionInventario::class)->calcular($a->id, true)->sole();
        $this->assertTrue($reponer['riesgo']);
        $this->assertSame($b->id, $reponer['traslado']['almacen_id']);
        $this->assertSame($reponer['reposicion'], $reponer['traslado']['cantidad']);
        app(AvisosOperativos::class)->generar();
        $this->assertSame(1, $usuario->notifications()->where('data->tipo', 'riesgo_stock')->count());
        app(AvisosOperativos::class)->generar();
        $this->assertSame(1, $usuario->notifications()->where('data->tipo', 'riesgo_stock')->count());
        $this->actingAs($usuario)->get(route('admin.reposicion.index'))
            ->assertOk()->assertSee('Riesgo de agotamiento')->assertDontSee('Preparar traslado');
        $admin = User::factory()->create(['rol' => User::ROLE_SUPER_ADMIN]);
        $this->actingAs($admin)->get(route('admin.reposicion.index', ['almacen_id' => $a->id]))
            ->assertOk()->assertSee('Preparar traslado')->assertSee('Preparar compra');
        $this->get(route('admin.transferencias.create', ['preparar' => 1, 'origen' => $b->id,
            'destino' => $a->id, 'producto' => $producto->id, 'cantidad' => 2]))->assertOk();
    }

    public function test_guarda_la_primera_emision_y_evita_medir_error_en_periodos_con_quiebres(): void
    {
        $this->travelTo(now()->setDate(2026, 9, 10)->startOfDay());
        $a = $this->almacen('Mostrador');
        $b = $this->almacen('Depósito');
        $producto = $this->producto();
        $historial = app(HistorialPronosticos::class);
        $serie = ['id' => $producto->id, 'meses_con_ventas' => 3, 'proyeccion' => [12, 13, 14]];
        $historial->guardar($a->id, [$serie]);
        $historial->guardar($a->id, [array_replace($serie, ['proyeccion' => [40, 40, 40]])]);
        $historial->guardar($b->id, [$serie]);
        $this->movimiento($a, $producto, '2026-09-30', 50);
        $this->movimiento($a, $producto, '2026-10-15', 40, 10);
        $this->movimiento($b, $producto, '2026-10-15', 0, 5);

        $this->travelTo(now()->setDate(2026, 11, 2)->startOfDay());
        $historial->evaluar();
        $this->assertDatabaseCount('pronosticos_operativos', 6);
        $this->assertSame(['evaluados' => 2, 'quiebres' => 1, 'error' => 20.0], $historial->resumen(null));
        $this->assertDatabaseHas('pronosticos_operativos', ['almacen_id' => $b->id, 'horizonte' => 1,
            'previsto' => 12, 'vendido' => 5, 'primer_dia_sin_stock' => '2026-10-01']);
    }

    public function test_plazo_por_proveedor_se_mide_hasta_completar_la_linea(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 24)->startOfDay());
        $almacen = $this->almacen('Mostrador');
        $producto = $this->producto();
        $proveedor = Proveedores::create(['nombre' => 'Proveedor de prueba', 'numero_documento' => '1',
            'identidad_id' => Identidades::create(['nombre' => 'NIT'])->id]);
        $datos = ['tipo_comprobante' => 1, 'proveedor_id' => $proveedor->id, 'almacen_id' => $almacen->id, 'total' => 10];
        foreach ([4, 6, 8] as $indice => $plazo) {
            $emision = now()->subMonths(3)->addDays($indice);
            $orden = OrdenesCompra::create($datos + ['serie' => 'OC', 'correlativo' => $indice + 1,
                'fecha' => $emision, 'estado' => 'recibida']);
            DB::table('orden_compra_lineas')->insert(['orden_id' => $orden->id, 'producto_id' => $producto->id,
                'cantidad' => 2, 'recibida' => 2, 'precio' => 5]);
            foreach ([1, $plazo] as $recepcion => $dias) {
                $compra = Compras::create($datos + ['serie' => 'C', 'correlativo' => 2 * $indice + $recepcion + 1,
                    'fecha' => $emision->copy()->addDays($dias), 'orden_compra_id' => $orden->id]);
                $compra->detalles()->create(['producto_id' => $producto->id, 'cantidad' => 1, 'precio' => 5, 'subtotal' => 5]);
                app(\App\Services\Kardex::class)->registrar($compra, $producto->id, $almacen->id, 1, 5, 'Recepción de prueba');
            }
        }

        $fila = app(ReposicionInventario::class)->calcular($almacen->id)->sole();
        $this->assertSame(6, $fila['entrega']);
        $this->assertSame(3, $fila['proveedor']['muestras']);
    }
}
