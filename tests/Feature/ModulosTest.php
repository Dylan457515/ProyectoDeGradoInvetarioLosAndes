<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Modulos;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ModulosTest extends TestCase
{
    use RefreshDatabase;

    public function test_superadministrador_configura_modulos_y_recupera_los_valores_iniciales(): void
    {
        $gerente = User::factory()->create(['rol' => User::ROLE_GERENTE]);
        $admin = User::factory()->create(['rol' => User::ROLE_SUPER_ADMIN]);
        $ruta = route('admin.configuracion.modulos.index');
        $guardar = route('admin.configuracion.modulos.update');
        $estados = array_fill_keys(array_keys(Modulos::CATALOGO), 'visible');
        $estados['proveedores'] = 'oculto';
        $estados['compras'] = 'desactivado';
        $estados['pronostico'] = 'desactivado';

        $this->actingAs($gerente)->get($ruta)->assertForbidden();
        $this->put($guardar, ['modulos' => $estados])->assertForbidden();
        $this->actingAs($admin)->get($ruta)->assertOk()->assertSee('Guardar módulos');
        $this->put($guardar, ['modulos' => $estados])->assertRedirect(route('password.confirm'));
        $this->withSession(['auth.password_confirmed_at' => now()->timestamp]);
        $this->put($guardar, ['modulos' => [...$estados, 'usuarios' => 'desactivado']])->assertSessionHasErrors('modulos');
        $this->put($guardar, ['modulos' => $estados])->assertRedirect($ruta);

        $this->get(route('admin.dashboard'))->assertOk()
            ->assertDontSee('"'.route('admin.proveedores.index').'"', false)
            ->assertDontSee('Compras netas del mes')
            ->assertDontSee('Proyección de demanda');
        $this->get(route('admin.proveedores.index'))->assertOk();
        $this->get(route('admin.compras.index'))->assertForbidden();
        $this->get(route('admin.ordenes.index'))->assertForbidden();
        $this->get(route('admin.reportes.indice', ['reporte' => 'compras', 'formato' => 'pdf']))->assertForbidden();
        $this->get(route('admin.usuarios.index'))->assertOk();
        $this->artisan('control:pronostico')->expectsOutput('El pronóstico está desactivado en Ajustes.')->assertSuccessful();
        $evento = DB::table('auditoria_pendiente')
            ->where('modulo_afectado', 'configuraciones_sistema')
            ->whereNotNull('valores_nuevos->proveedores')
            ->sole();
        $this->assertSame('oculto', json_decode($evento->valores_nuevos, true)['proveedores']);

        $this->post(route('admin.configuracion.modulos.restablecer'), ['confirmar' => '1'])->assertRedirect($ruta);
        $this->get(route('admin.compras.index'))->assertOk();
        $this->get(route('admin.ordenes.index'))->assertOk();
    }

    public function test_desactivar_integraciones_bloquea_tokens_ya_emitidos(): void
    {
        $bodeguero = User::factory()->create(['rol' => User::ROLE_BODEGUERO]);
        $token = $bodeguero->createToken('Token de prueba', ['inventario:leer'], now()->addDay());
        app(Modulos::class)->guardar(['integraciones' => 'desactivado']);

        $this->withToken($token->plainTextToken)->getJson(route('api.inventario.almacenes'))
            ->assertForbidden()->assertJsonPath('message', 'Este módulo está desactivado en Ajustes.');
        $this->assertSame(1, $bodeguero->tokens()->count());
    }
}
