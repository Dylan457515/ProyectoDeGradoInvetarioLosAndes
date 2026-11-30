<?php

namespace Tests\Feature;

use App\Models\Almacenes;
use App\Models\Categorias;
use App\Models\Productos;
use App\Models\User;
use App\Services\Ajustes;
use App\Services\Marca;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdministracionControlTest extends TestCase
{
    use RefreshDatabase;

    public function test_superadministrador_crea_usuarios_y_protege_su_propio_acceso(): void
    {
        $admin = User::factory()->create(['rol' => User::ROLE_SUPER_ADMIN, 'activo' => true]);
        $datos = [
            'name' => 'Usuario de prueba', 'email' => 'operador@control.example', 'rol' => User::ROLE_VENDEDOR,
            'activo' => '1', 'password' => 'TemporalPrueba21!', 'password_confirmation' => 'TemporalPrueba21!',
        ];
        $this->actingAs($admin)->withSession(['auth.password_confirmed_at' => now()->timestamp])
            ->get(route('admin.usuarios.create'))->assertOk()->assertSee('Nuevo usuario');
        $this->post(route('admin.usuarios.store'), $datos)->assertRedirect(route('admin.usuarios.index'));
        $usuario = User::where('email', $datos['email'])->firstOrFail();
        $this->assertTrue($usuario->activo);
        $this->actingAs($usuario)->get(route('admin.usuarios.index'))->assertForbidden();
        $this->actingAs($admin)->put(route('admin.usuarios.update', $admin), [
            'name' => $admin->name, 'email' => $admin->email, 'rol' => User::ROLE_SUPER_ADMIN, 'activo' => '0',
        ])->assertSessionHasErrors('activo');
        $this->put(route('admin.usuarios.update', $usuario), [...$datos, 'activo' => '0', 'password' => null])
            ->assertRedirect(route('admin.usuarios.index'));
        auth()->logout();
        $this->post('/login', ['email' => $datos['email'], 'password' => $datos['password']])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_ajustes_guardan_imagen_encuadre_y_visibilidad(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['rol' => User::ROLE_SUPER_ADMIN, 'activo' => true]);
        $perfil = app(Ajustes::class)->valores();
        $this->actingAs($admin)->get(route('admin.configuracion.index'))->assertOk()->assertSee('Guardar ajustes');
        $this->post(route('admin.configuracion.update'), [
            ...$perfil, '_method' => 'PUT', 'nombre' => 'Inventario QA',
            'zoom' => 140, 'horizontal' => 35, 'logo_login' => '0',
            'logo' => UploadedFile::fake()->image('ejemplo.png', 480, 240),
        ])->assertSessionHasNoErrors()->assertRedirect(route('admin.configuracion.index'));
        app()->forgetInstance(Marca::class);
        $marca = app(Marca::class);
        Storage::disk('local')->assertExists($marca->archivo());
        $this->assertSame('Inventario QA', $marca->datos()['nombre']);
        $this->assertEquals(140, $marca->datos()['zoom']);
        $this->assertFalse($marca->visible('login'));
        $this->assertTrue($marca->visible('panel'));
        $this->get(route('marca.logo'))->assertOk()->assertHeader('Content-Type', 'image/png');
    }

    public function test_exporta_pdf_excel_e_impresion_con_el_almacen_del_usuario(): void
    {
        $almacen = Almacenes::create(['nombre' => 'Mostrador QA', 'ubicacion' => 'El Alto']);
        $otro = Almacenes::create(['nombre' => 'Depósito de otro usuario', 'ubicacion' => 'El Alto']);
        $usuario = User::factory()->create(['rol' => User::ROLE_VENDEDOR, 'activo' => true, 'almacen_id' => $almacen->id]);
        $categoria = Categorias::create(['nombre' => 'Papelería QA']);
        Productos::create(['nombre' => 'Cuaderno QA', 'precio' => 15, 'categoria_id' => $categoria->id, 'sku' => '001-QA']);
        $this->actingAs($usuario);
        $ruta = fn (string $formato) => route('admin.reportes.indice', [
            'reporte' => 'existencias', 'formato' => $formato, 'almacen' => $otro->id,
        ]);
        $this->get($ruta('imprimir'))->assertOk()->assertSee('Mostrador QA')->assertDontSee($otro->nombre)->assertSee('window.print()', false);
        $pdf = $this->get($ruta('pdf'))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $pdf->getContent());
        $xlsx = $this->get($ruta('xlsx'))->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->assertStringStartsWith('PK', $xlsx->streamedContent());
    }
}
