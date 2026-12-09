<?php

namespace Tests\Feature;

use App\Models\Almacenes;
use App\Models\Categorias;
use App\Models\Clientes;
use App\Models\Identidades;
use App\Models\Productos;
use App\Models\Proveedores;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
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
    public function test_muestra_un_aviso_y_conserva_el_registro_vinculado(string $catalogo): void
    {
        $admin = User::factory()->create(['rol' => User::ROLE_SUPER_ADMIN, 'activo' => true]);
        $almacen = Almacenes::create(['nombre' => 'Central', 'ubicacion' => 'El Alto']);
        $identidad = Identidades::create(['nombre' => 'CI']);
        $cliente = Clientes::create(['nombre' => 'Cliente', 'numero_documento' => '1', 'identidad_id' => $identidad->id]);
        $proveedor = Proveedores::create(['nombre' => 'Proveedor', 'numero_documento' => '2', 'identidad_id' => $identidad->id]);
        $categoria = Categorias::create(['nombre' => 'Papelería']);
        $categoriaConFactor = Categorias::create(['nombre' => 'Temporada']);
        $producto = Productos::create(['nombre' => 'Cuaderno', 'precio' => 12, 'sku' => 'CU-01', 'categoria_id' => $categoria->id]);

        $documento = ['tipo_comprobante' => 1, 'serie' => 'PR', 'correlativo' => 1, 'fecha' => now(), 'total' => 12];
        DB::table('ventas')->insert($documento + ['cliente_id' => $cliente->id, 'almacen_id' => $almacen->id]);
        $orden = DB::table('ordenes_compras')->insertGetId($documento + ['proveedor_id' => $proveedor->id]);
        DB::table('orden_compra_lineas')->insert(['orden_id' => $orden, 'producto_id' => $producto->id, 'cantidad' => 1, 'precio' => 12]);
        DB::table('factores_estacionales')->insert(['nombre_evento' => 'Temporada', 'categoria_id' => $categoriaConFactor->id]);

        $registro = [
            'almacenes' => $almacen, 'identidades' => $identidad, 'clientes' => $cliente,
            'proveedores' => $proveedor, 'categorias' => $categoriaConFactor, 'productos' => $producto,
        ][$catalogo];

        $this->actingAs($admin)->delete(route("admin.{$catalogo}.destroy", $registro))
            ->assertRedirect(route("admin.{$catalogo}.index"))
            ->assertSessionHas('swal.icon', 'error');

        $this->assertDatabaseHas($registro->getTable(), ['id' => $registro->id]);
    }

    public function test_elimina_un_registro_sin_vinculos(): void
    {
        $admin = User::factory()->create(['rol' => User::ROLE_SUPER_ADMIN, 'activo' => true]);
        $identidad = Identidades::create(['nombre' => 'Documento de prueba']);

        $this->actingAs($admin)->delete(route('admin.identidades.destroy', $identidad))
            ->assertRedirect(route('admin.identidades.index'))
            ->assertSessionHas('swal.icon', 'success');

        $this->assertDatabaseMissing('identidades', ['id' => $identidad->id]);
    }
}
