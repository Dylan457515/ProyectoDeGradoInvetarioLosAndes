<?php

namespace Tests\Feature;

use App\Models\Identidades;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class TelefonoContactoTest extends TestCase
{
    use RefreshDatabase;

    public static function contactos(): array
    {
        return [['clientes'], ['proveedores']];
    }

    #[DataProvider('contactos')]
    public function test_guarda_el_telefono_y_rechaza_letras(string $tabla): void
    {
        $this->actingAs(User::factory()->create(['rol' => User::ROLE_SUPER_ADMIN]));
        $identidad = Identidades::create(['nombre' => 'CI']);
        $datos = ['identidad_id' => $identidad->id, 'numero_documento' => '12345', 'nombre' => 'María Soto'];
        $base = "admin.{$tabla}";

        $this->get(route("{$base}.create"))->assertOk()->assertSee('type="tel"', false);
        $this->post(route("{$base}.store"), [...$datos, 'telefono' => '7055AB11'])
            ->assertSessionHasErrors('telefono');
        $this->assertDatabaseCount($tabla, 0);

        $this->post(route("{$base}.store"), [...$datos, 'telefono' => '070551234'])
            ->assertRedirect(route("{$base}.index"));
        $registro = DB::table($tabla)->sole();
        $this->assertSame('070551234', $registro->telefono);
        $this->get(route("{$base}.edit", $registro->id))->assertOk()->assertSee('070551234');
        $this->put(route("{$base}.update", $registro->id), [...$datos, 'telefono' => '+591 7055-1234'])
            ->assertRedirect(route("{$base}.index"));
        $this->put(route("{$base}.update", $registro->id), [...$datos, 'telefono' => '---'])
            ->assertSessionHasErrors('telefono');
        $this->assertDatabaseHas($tabla, ['id' => $registro->id, 'telefono' => '+591 7055-1234']);
    }
}
