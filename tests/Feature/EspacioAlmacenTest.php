<?php

namespace Tests\Feature;

use App\Livewire\Admin\Transferencias\CreateTransferencia;
use App\Livewire\Admin\Ventas\CreateVenta;
use App\Models\Almacenes;
use App\Models\Categorias;
use App\Models\Clientes;
use App\Models\Identidades;
use App\Models\Inventarios;
use App\Models\Productos;
use App\Models\User;
use App\Models\Ventas;
use App\Services\Kardex;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class EspacioAlmacenTest extends TestCase
{
    use RefreshDatabase;

    public function test_reserva_y_ubica_stock_sin_inventar_unidades(): void
    {
        [$sede, $producto] = $this->preparar();
        $zona = DB::table('zonas_almacen')->value('id');
        $this->post(route('admin.espacio.reservar', $sede), [
            'zona_id' => $zona, 'posiciones' => 2, 'motivo' => 'Recepción del viernes',
        ])->assertSessionHasNoErrors();
        $datos = [
            'zona_id' => $zona, 'producto_id' => $producto->id, 'codigo' => 'CAJA',
            'cantidad' => 20, 'unidades_por_posicion' => 5, 'ingreso' => today()->toDateString(),
        ];
        $this->post(route('admin.espacio.ubicar', $sede), $datos)->assertSessionHasErrors('items');
        $this->post(route('admin.espacio.ubicar', $sede), $datos + ['reserva_id' => DB::table('reservas_zona')->value('id')])
            ->assertSessionHasNoErrors();
        $this->get(route('admin.espacio.index', ['sede' => $sede->id]))->assertOk()
            ->assertSee('Estante A')->assertSee('4 ocupadas')->assertSee('CAJA')
            ->assertSeeInOrder(['aria-label="Ruta de navegación"', route('admin.dashboard'), route('admin.almacenes.index'),
                'aria-current="page">Espacio y rotación</span>', 'id="almacen-espacio"', 'Posiciones libres'], false)
            ->assertDontSee('<h6', false);
        $this->assertEquals(32, app(Kardex::class)->ultimo($producto->id, $sede->id)->cantidad_balance);
        $this->assertDatabaseHas('lotes_almacen', ['codigo' => 'CAJA', 'cantidad' => 20]);
        $this->assertDatabaseHas('historial_lotes', ['accion' => 'ubicado', 'cantidad' => 20]);

        $this->actingAs(User::factory()->create(['rol' => User::ROLE_BODEGUERO, 'almacen_id' => $sede->id]));
        $otra = Almacenes::create(['nombre' => 'Otra sede']);
        $this->get(route('admin.espacio.index', ['sede' => $otra->id]))->assertNotFound();
        $this->postJson(route('admin.espacio.ubicar', $otra), $datos)->assertForbidden();
    }

    public function test_fefo_omite_vencidos_descuenta_el_lote_correcto_y_preserva_su_identidad_en_transferencia(): void
    {
        [$sede, $producto, $usuario] = $this->preparar();
        $zona = DB::table('zonas_almacen')->value('id');
        $this->post(route('admin.espacio.reglas', $sede), [
            'producto_id' => $producto->id, 'rotacion' => 'fefo', 'habilitado' => 1,
        ])->assertSessionHasNoErrors();
        foreach ([['VENCIDO', -4, -1], ['A', -3, 60], ['B', -2, 15]] as [$codigo, $ingreso, $vence]) {
            $this->post(route('admin.espacio.ubicar', $sede), [
                'zona_id' => $zona, 'producto_id' => $producto->id, 'codigo' => $codigo,
                'cantidad' => 10, 'unidades_por_posicion' => 10,
                'ingreso' => today()->addDays($ingreso)->toDateString(),
                'vence' => today()->addDays($vence)->toDateString(),
            ])->assertSessionHasNoErrors();
        }
        $cliente = Clientes::create(['nombre' => 'Cliente', 'numero_documento' => '1',
            'identidad_id' => Identidades::create(['nombre' => 'CI'])->id]);
        Livewire::actingAs($usuario)->test(CreateVenta::class)
            ->set('almacen_id', $sede->id)->set('cliente_id', $cliente->id)
            ->set('producto_id', $producto->id)->set('cantidad', 4)->set('precio', 10)
            ->call('addItem')->call('save')->assertHasNoErrors()->assertRedirect(route('admin.ventas.index'));
        $this->assertDatabaseHas('lotes_almacen', ['codigo' => 'B', 'cantidad' => 6]);
        $this->assertDatabaseHas('lotes_almacen', ['codigo' => 'VENCIDO', 'cantidad' => 10]);

        $destino = Almacenes::create(['nombre' => 'Otra sede']);
        Livewire::test(CreateTransferencia::class)
            ->set('almacen_origen_id', $sede->id)->set('almacen_destino_id', $destino->id)
            ->set('producto_id', $producto->id)->set('cantidad', 3)
            ->call('addItem')->call('save')->assertHasNoErrors()->assertRedirect(route('admin.transferencias.index'));
        $this->assertDatabaseHas('lotes_almacen', ['codigo' => 'B', 'almacen_id' => $sede->id, 'cantidad' => 3]);
        $this->assertDatabaseHas('lotes_almacen', ['codigo' => 'B', 'almacen_id' => $destino->id, 'zona_id' => null,
            'vence' => today()->addDays(15)->toDateString(), 'cantidad' => 3]);

        $this->post(route('admin.espacio.reglas', $sede), [
            'producto_id' => $producto->id, 'rotacion' => 'manual', 'habilitado' => 1,
        ])->assertSessionHasNoErrors();
        $a = DB::table('lotes_almacen')->where('codigo', 'A')->value('id');
        Livewire::test(CreateVenta::class)
            ->set('almacen_id', $sede->id)->set('cliente_id', $cliente->id)
            ->set('producto_id', $producto->id)->assertSee('Lote para la salida')
            ->set('lote_id', $a)->set('cantidad', 2)->set('precio', 10)
            ->call('addItem')->call('save')->assertHasNoErrors()->assertRedirect(route('admin.ventas.index'));
        $this->assertDatabaseHas('lotes_almacen', ['codigo' => 'A', 'cantidad' => 8]);
        $this->get(route('admin.ventas.show', Ventas::latest('id')->firstOrFail()))->assertOk()->assertSee('Lotes despachados');
    }

    private function preparar(): array
    {
        $usuario = User::factory()->create(['rol' => User::ROLE_SUPER_ADMIN]);
        $this->actingAs($usuario);
        $sede = Almacenes::create(['nombre' => 'Almacén Central']);
        $producto = Productos::create(['nombre' => 'Pegamento', 'sku' => 'PEG', 'precio' => 10,
            'categoria_id' => Categorias::create(['nombre' => 'Útiles'])->id]);
        Inventarios::create([
            'producto_id' => $producto->id, 'almacen_id' => $sede->id, 'inventariable_type' => Ventas::class,
            'inventariable_id' => 1, 'cantidad_balance' => 32,
        ]);
        $this->post(route('admin.espacio.zonas', $sede), [
            'nombre' => 'Estante A', 'tipo' => 'Estantería', 'capacidad' => 4, 'en_servicio' => 1,
        ])->assertSessionHasNoErrors();

        return [$sede, $producto, $usuario];
    }
}
