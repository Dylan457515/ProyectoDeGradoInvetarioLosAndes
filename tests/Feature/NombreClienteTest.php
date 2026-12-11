<?php

namespace Tests\Feature;

use App\Models\Clientes;
use App\Models\Identidades;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NombreClienteTest extends TestCase
{
    use RefreshDatabase;

    public function test_rechaza_numeros_en_el_nombre_al_crear_y_editar_un_cliente(): void
    {
        $this->actingAs(User::factory()->create(['rol' => User::ROLE_SUPER_ADMIN]));
        $identidad = Identidades::create(['nombre' => 'CI']);
        $datos = ['identidad_id' => $identidad->id, 'numero_documento' => '012345', 'nombre' => 'Ana María-Soto'];

        $this->get(route('admin.clientes.create'))->assertOk()->assertSee('pattern="[^\p{N}]*"', false);
        $this->post(route('admin.clientes.store'), [...$datos, 'nombre' => 'Ana 1'])
            ->assertSessionHasErrors('nombre');
        $this->post(route('admin.clientes.store'), $datos)->assertRedirect(route('admin.clientes.index'));
        $cliente = Clientes::sole();
        $this->get(route('admin.clientes.edit', $cliente))->assertOk()->assertSee('pattern="[^\p{N}]*"', false);
        $this->put(route('admin.clientes.update', $cliente), [...$datos, 'nombre' => 'Ana ４'])
            ->assertSessionHasErrors('nombre');
        $this->assertSame('Ana María-Soto', $cliente->fresh()->nombre);
        $this->assertSame('012345', $cliente->fresh()->numero_documento);
    }
}
