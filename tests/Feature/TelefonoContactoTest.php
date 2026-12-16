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

    public function test_el_telefono_de_usuario_es_opcional_y_se_puede_editar(): void
    {
        $this->actingAs(User::factory()->create(['rol' => User::ROLE_SUPER_ADMIN]))
            ->withSession(['auth.password_confirmed_at' => now()->timestamp]);
        $datos = ['name' => 'María Soto', 'email' => 'maria.qa@gmail.com', 'rol' => User::ROLE_VENDEDOR, 'activo' => '1'];
        $clave = ['password' => 'TemporalPrueba21!', 'password_confirmation' => 'TemporalPrueba21!'];
        $lista = route('admin.usuarios.index');

        $this->get(route('admin.usuarios.create'))->assertOk()->assertSee('Teléfono (opcional)')->assertSee('type="tel"', false);
        $this->post(route('admin.usuarios.store'), [...$datos, ...$clave, 'telefono' => '70AB1234'])
            ->assertSessionHasErrors('telefono');
        $this->post(route('admin.usuarios.store'), [...$datos, ...$clave])->assertRedirect($lista);
        $usuario = User::where('email', $datos['email'])->firstOrFail();
        $this->assertNull($usuario->telefono);
        $actualizar = route('admin.usuarios.update', $usuario);

        $this->put($actualizar, [...$datos, 'telefono' => '+591 7055-1234'])->assertRedirect($lista);
        $this->get(route('admin.usuarios.edit', $usuario))->assertOk()->assertSee('+591 7055-1234');
        $this->put($actualizar, $datos)->assertRedirect($lista);
        $this->assertSame('+591 7055-1234', $usuario->fresh()->telefono);
        $this->assertArrayNotHasKey('telefono', $usuario->fresh()->toArray());
        $this->put($actualizar, [...$datos, 'telefono' => ''])->assertRedirect($lista);
        $this->assertNull($usuario->fresh()->telefono);
    }
}
