<?php

namespace Tests\Feature;

use App\Livewire\Admin\Compras\CreateCompra;
use App\Models\Almacenes;
use App\Models\Categorias;
use App\Models\Clientes;
use App\Models\Identidades;
use App\Models\Productos;
use App\Models\Proveedores;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class EliminacionCatalogosTest extends TestCase
{
    use RefreshDatabase;

    public static function catalogos(): array
    {
        return array_map(fn ($catalogo) => [$catalogo], [
            'categorias', 'productos', 'almacenes', 'identidades', 'proveedores', 'clientes',
        ]);
    }

    #[DataProvider('catalogos')]
    public function test_archiva_y_reactiva_sin_borrar_las_referencias_historicas(string $catalogo): void
    {
        $admin = User::factory()->create(['rol' => User::ROLE_SUPER_ADMIN, 'activo' => true]);
        $almacen = Almacenes::create(['nombre' => 'Central', 'ubicacion' => 'El Alto']);
        $identidad = Identidades::create(['nombre' => 'CI']);
        $otraIdentidad = Identidades::create(['nombre' => 'Pasaporte']);
        $cliente = Clientes::create(['nombre' => 'Cliente', 'numero_documento' => '1', 'identidad_id' => $identidad->id]);
        $proveedor = Proveedores::create(['nombre' => 'Proveedor', 'numero_documento' => '2', 'identidad_id' => $identidad->id]);
        $categoria = Categorias::create(['nombre' => 'Papelería']);
        $categoriaConFactor = Categorias::create(['nombre' => 'Temporada']);
        $producto = Productos::create(['nombre' => 'Cuaderno', 'precio' => 12, 'sku' => 'CU-01', 'categoria_id' => $categoria->id]);

        $documento = ['tipo_comprobante' => 1, 'serie' => 'PR', 'correlativo' => 1, 'fecha' => now(), 'total' => 12];
        $venta = DB::table('ventas')->insertGetId($documento + ['cliente_id' => $cliente->id, 'almacen_id' => $almacen->id]);
        $orden = DB::table('ordenes_compras')->insertGetId($documento + ['proveedor_id' => $proveedor->id]);
        DB::table('orden_compra_lineas')->insert(['orden_id' => $orden, 'producto_id' => $producto->id, 'cantidad' => 1, 'precio' => 12]);
        DB::table('factores_estacionales')->insert(['nombre_evento' => 'Temporada', 'categoria_id' => $categoriaConFactor->id]);

        $registro = [
            'almacenes' => $almacen, 'identidades' => $otraIdentidad, 'clientes' => $cliente,
            'proveedores' => $proveedor, 'categorias' => $categoriaConFactor, 'productos' => $producto,
        ][$catalogo];

        $ruta = route('admin.catalogos.archivo', [$catalogo, $registro->id]);
        $this->actingAs($admin)->patch($ruta, ['archivado' => '1'])
            ->assertRedirect(route("admin.{$catalogo}.index"))
            ->assertSessionHas('swal.icon', 'success');

        $this->assertNotNull($registro->fresh()->archivado_en);
        $this->assertFalse($registro->newQuery()->activos()->whereKey($registro->id)->exists());
        $this->get(route("admin.{$catalogo}.index"))->assertOk()->assertSee('Reactivar');
        $this->assertDatabaseHas('ventas', ['id' => $venta, 'cliente_id' => $cliente->id]);
        $this->assertDatabaseHas('orden_compra_lineas', ['orden_id' => $orden, 'producto_id' => $producto->id]);

        $this->patch($ruta, ['archivado' => '0'])
            ->assertRedirect(route("admin.{$catalogo}.index"))
            ->assertSessionHas('swal.icon', 'success');

        $this->assertDatabaseHas($registro->getTable(), ['id' => $registro->id, 'archivado_en' => null]);
    }

    public function test_un_documento_activo_vinculado_no_se_puede_archivar(): void
    {
        $admin = User::factory()->create(['rol' => User::ROLE_SUPER_ADMIN, 'activo' => true]);
        $identidad = Identidades::create(['nombre' => 'Documento de prueba']);
        Clientes::create(['nombre' => 'Cliente', 'numero_documento' => '1', 'identidad_id' => $identidad->id]);

        $this->actingAs($admin)->patch(route('admin.catalogos.archivo', ['identidades', $identidad->id]), ['archivado' => 1])
            ->assertRedirect(route('admin.identidades.index'))
            ->assertSessionHas('swal.icon', 'error');

        $this->assertDatabaseHas('identidades', ['id' => $identidad->id, 'archivado_en' => null]);
    }

    public function test_una_compra_abierta_no_guarda_un_producto_archivado_despues_de_agregarlo(): void
    {
        $admin = User::factory()->create(['rol' => User::ROLE_SUPER_ADMIN, 'activo' => true]);
        $categoria = Categorias::create(['nombre' => 'Papelería']);
        $producto = Productos::create(['nombre' => 'Cuaderno', 'precio' => 12, 'sku' => 'CU-01', 'categoria_id' => $categoria->id]);
        $identidad = Identidades::create(['nombre' => 'CI']);
        $proveedor = Proveedores::create(['nombre' => 'Proveedor', 'numero_documento' => '2', 'identidad_id' => $identidad->id]);
        $almacen = Almacenes::create(['nombre' => 'Central', 'ubicacion' => 'El Alto']);
        $compra = Livewire::actingAs($admin)->test(CreateCompra::class)
            ->set('almacen_id', $almacen->id)->set('proveedor_id', $proveedor->id)
            ->set('producto_id', $producto->id)->set('cantidad', 1)->set('precio', 12)->call('addItem');

        $ruta = route('admin.catalogos.archivo', ['productos', $producto->id]);
        $this->patch($ruta, ['archivado' => 1])->assertSessionHas('swal.icon', 'success');
        $compra->call('save')->assertHasErrors('items');
        $this->assertDatabaseCount('compras', 0);

        $this->patch($ruta, ['archivado' => 0])->assertSessionHas('swal.icon', 'success');
        $compra->call('save')->assertRedirect(route('admin.compras.index'));
        $this->patch($ruta, ['archivado' => 1])->assertSessionHas('swal.icon', 'error');
        $this->assertDatabaseHas('productos', ['id' => $producto->id, 'archivado_en' => null]);
    }

    public function test_no_existe_la_eliminacion_de_cuenta_desde_el_perfil(): void
    {
        $usuario = User::factory()->create(['rol' => User::ROLE_VENDEDOR, 'activo' => true]);

        $this->actingAs($usuario)->get(route('profile.show'))->assertOk()
            ->assertDontSeeLivewire('profile.delete-user-form');
        $this->assertDatabaseHas('users', ['id' => $usuario->id, 'activo' => true]);
    }
}
