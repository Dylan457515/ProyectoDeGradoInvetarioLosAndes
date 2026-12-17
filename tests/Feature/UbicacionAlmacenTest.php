<?php

namespace Tests\Feature;

use App\Models\Almacenes;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class UbicacionAlmacenTest extends TestCase
{
    use RefreshDatabase;

    public function test_se_guarda_el_punto_y_se_puede_quitar_conservando_la_direccion(): void
    {
        $this->actingAs(User::factory()->create(['rol' => User::ROLE_GERENTE, 'activo' => true]));
        $datos = ['nombre' => 'Depósito norte', 'ubicacion' => 'Calle Bolívar, El Alto'];
        $this->get(route('admin.almacenes.create'))->assertOk()->assertSee('Elegir ubicación en el mapa');
        $this->post(route('admin.almacenes.store'), $datos + ['latitud' => -16.50])->assertSessionHasErrors('longitud');
        $this->post(route('admin.almacenes.store'), $datos + ['latitud' => 91, 'longitud' => -68.17])->assertSessionHasErrors('latitud');
        $this->post(route('admin.almacenes.store'), $datos + ['latitud' => -16.50, 'longitud' => -68.17])
            ->assertRedirect(route('admin.almacenes.index'));

        $almacen = Almacenes::firstOrFail();
        $this->assertEquals(-16.50, $almacen->latitud);
        $this->assertEquals(-68.17, $almacen->longitud);
        $this->get(route('admin.almacenes.edit', $almacen))->assertOk()->assertSee($datos['ubicacion']);
        $this->put(route('admin.almacenes.update', $almacen), $datos + ['latitud' => null, 'longitud' => null])
            ->assertRedirect(route('admin.almacenes.edit', $almacen));
        $this->assertDatabaseHas('almacenes', $datos + ['latitud' => null, 'longitud' => null]);
    }

    public function test_busqueda_y_direccion_son_restringidas_y_manejan_una_caida_del_proveedor(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            '*/api?*' => Http::response(['features' => [[
                'properties' => ['name' => 'Plaza Murillo', 'city' => 'La Paz', 'state' => 'La Paz'],
                'geometry' => ['coordinates' => [-68.133, -16.496]],
            ]]]),
            '*/reverse?*' => Http::response(null, 503),
        ]);
        $busqueda = route('admin.almacenes.ubicacion.buscar', ['q' => 'Plaza Murillo']);
        $direccion = route('admin.almacenes.ubicacion.direccion', ['lat' => -16.496, 'lon' => -68.133]);

        $this->actingAs(User::factory()->create(['rol' => User::ROLE_VENDEDOR, 'activo' => true]))
            ->getJson($busqueda)->assertForbidden();
        $this->actingAs(User::factory()->create(['rol' => User::ROLE_GERENTE, 'activo' => true]))
            ->getJson($busqueda)->assertOk()->assertExactJson([
                ['direccion' => 'Plaza Murillo, La Paz', 'lat' => -16.496, 'lon' => -68.133],
            ]);
        $this->getJson($busqueda)->assertOk();
        Http::assertSentCount(1);
        $this->getJson($direccion)->assertServiceUnavailable()->assertJsonStructure(['message']);
    }
}
