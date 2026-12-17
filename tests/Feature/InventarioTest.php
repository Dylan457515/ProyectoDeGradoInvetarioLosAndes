<?php

namespace Tests\Feature;

use App\Livewire\Admin\Compras\CreateCompra;
use App\Livewire\Admin\Ventas\CreateVenta;
use App\Models\Almacenes;
use App\Models\Categorias;
use App\Models\Clientes;
use App\Models\Identidades;
use App\Models\Inventarios;
use App\Models\Productos;
use App\Models\Proveedores;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class InventarioTest extends TestCase
{
    use RefreshDatabase;

    public function test_el_sku_se_genera_y_no_se_puede_cambiar_desde_el_formulario(): void
    {
        $this->actingAs(User::factory()->create(['rol' => User::ROLE_SUPER_ADMIN]));
        $categoria = Categorias::create(['nombre' => 'Papelería']);
        $datos = [
            'nombre' => 'Cuaderno', 'categoria_id' => $categoria->id, 'precio' => 15,
            'stock_minimo' => 3, 'codigo_barras' => '7501234567893',
        ];

        $this->post(route('admin.productos.store'), [...$datos, 'sku' => 'INGRESADO'])
            ->assertRedirect(route('admin.productos.index'));
        $producto = Productos::where('nombre', $datos['nombre'])->firstOrFail();
        $this->assertMatchesRegularExpression('/^LA-[0-9A-Z]{26}$/', $producto->sku);
        $this->assertSame($datos['codigo_barras'], $producto->codigo_barras);

        $this->put(route('admin.productos.update', $producto), [...$datos, 'sku' => 'CAMBIADO', 'precio' => 16])
            ->assertRedirect(route('admin.productos.edit', $producto));
        $this->assertSame($producto->sku, $producto->fresh()->sku);
        $this->assertEquals(16, $producto->fresh()->precio);
    }

    public function test_registra_entradas_y_salida_al_costo_promedio_y_revierte_una_venta_insuficiente(): void
    {
        $user = User::factory()->create(['rol' => User::ROLE_SUPER_ADMIN, 'activo' => true]);
        Livewire::actingAs($user);
        $almacen = Almacenes::create(['nombre' => 'Depósito de prueba', 'ubicacion' => 'El Alto']);
        $categoria = Categorias::create(['nombre' => 'Papelería']);
        $producto = Productos::create(['nombre' => 'Cuaderno', 'precio' => 15, 'categoria_id' => $categoria->id, 'sku' => 'P-01']);
        $identidad = Identidades::create(['nombre' => 'CI']);
        $proveedor = Proveedores::create(['nombre' => 'Proveedor de prueba', 'numero_documento' => '1', 'identidad_id' => $identidad->id]);
        $cliente = Clientes::create(['nombre' => 'Cliente de prueba', 'numero_documento' => '1', 'identidad_id' => $identidad->id]);

        $compra = Livewire::test(CreateCompra::class)
            ->assertStatus(200)
            ->set('almacen_id', $almacen->id)->set('proveedor_id', $proveedor->id)
            ->set('producto_id', $producto->id)->set('cantidad', 10)->set('precio', 4)
            ->call('addItem')->assertStatus(200)->assertCount('items', 1)
            ->set('producto_id', $producto->id)->set('cantidad', 10)->set('precio', 6)
            ->call('addItem')->assertStatus(200)->assertCount('items', 2)
            ->call('save')->assertStatus(200);
        $compra->assertHasNoErrors();
        $this->assertSame(1, DB::table('compras')->count(), json_encode($compra->effects));
        $compra->assertRedirect(route('admin.compras.index'));
        $saldo = Inventarios::latest('id')->firstOrFail();
        $this->assertEquals(20, $saldo->cantidad_balance);
        $this->assertEquals(5, $saldo->costo_balance);

        $ventaPendiente = Livewire::test(CreateVenta::class)
            ->set('almacen_id', $almacen->id)->set('cliente_id', $cliente->id)
            ->set('producto_id', $producto->id)->set('cantidad', 20)->set('precio', 15)->call('addItem');

        Livewire::test(CreateVenta::class)
            ->set('almacen_id', $almacen->id)->set('cliente_id', $cliente->id)
            ->set('producto_id', $producto->id)->set('cantidad', 6)->set('precio', 12)
            ->call('addItem')->call('save')->assertHasNoErrors()->assertRedirect(route('admin.ventas.index'));

        $ventaPendiente->call('save')->assertNoRedirect();
        $saldo = Inventarios::latest('id')->firstOrFail();
        $this->assertEquals(14, $saldo->cantidad_balance);
        $this->assertEquals(70, $saldo->total_balance);
        $this->assertEquals(30, $saldo->total_salida);
        $this->assertSame(1, DB::table('ventas')->count());
        $this->assertEquals(72, DB::table('ventas')->value('total'));
        $this->assertSame(3, DB::table('detalles_productos')->count());
    }

    public function test_vendedor_no_puede_consultar_auditoria(): void
    {
        $user = User::factory()->create(['rol' => User::ROLE_VENDEDOR, 'activo' => true]);
        $this->actingAs($user)->get(route('admin.auditoria.index'))->assertForbidden();
    }

    public function test_vendedor_solo_puede_guardar_la_venta_con_el_precio_vigente_del_catalogo(): void
    {
        $almacen = Almacenes::create(['nombre' => 'Mostrador', 'ubicacion' => 'El Alto']);
        $vendedor = User::factory()->create(['rol' => User::ROLE_VENDEDOR, 'almacen_id' => $almacen->id]);
        $categoria = Categorias::create(['nombre' => 'Papelería']);
        $producto = Productos::create(['nombre' => 'Cuaderno', 'precio' => 15, 'categoria_id' => $categoria->id, 'sku' => 'P-01']);
        $identidad = Identidades::create(['nombre' => 'CI']);
        $cliente = Clientes::create(['nombre' => 'Cliente de prueba', 'numero_documento' => '1', 'identidad_id' => $identidad->id]);
        Inventarios::create(['producto_id' => $producto->id, 'almacen_id' => $almacen->id,
            'inventariable_type' => \App\Models\Compras::class, 'inventariable_id' => 1,
            'detalle' => 'Saldo inicial', 'cantidad_balance' => 10, 'costo_balance' => 5, 'total_balance' => 50]);

        $venta = Livewire::actingAs($vendedor)->test(CreateVenta::class)
            ->assertSee('Precio de catálogo')->assertSee('data-precio-catalogo', false)->assertDontSee('wire:model="precio"', false)
            ->assertSee('value="Automático"', false)->assertSee('id="venta-serie"', false)
            ->set('cliente_id', $cliente->id)
            ->set('producto_id', $producto->id)->assertSet('precio', 15)
            ->set('cantidad', 2)->set('precio', 1)->call('addItem')->assertHasNoErrors()->assertSet('total', 30);

        $producto->update(['precio' => 18]);
        $venta->call('save')->assertHasErrors('items');
        $this->assertDatabaseCount('ventas', 0);

        $venta->call('removeItem', 0)->set('producto_id', $producto->id)
            ->set('cantidad', 2)->call('addItem')->call('save')->assertRedirect(route('admin.ventas.index'));
        $this->assertDatabaseHas('ventas', ['total' => 36, 'serie' => 'V001', 'correlativo' => 1]);
        $this->assertDatabaseHas('detalles_productos', ['producto_id' => $producto->id, 'precio' => 18, 'subtotal' => 36]);
    }
}
