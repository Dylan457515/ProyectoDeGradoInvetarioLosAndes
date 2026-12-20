<?php

namespace Tests\Feature;

use App\Models\Almacenes;
use App\Models\Categorias;
use App\Models\Compras;
use App\Models\FactoresEstacionales;
use App\Models\Inventarios;
use App\Models\Productos;
use App\Models\User;
use App\Models\Ventas;
use App\Services\Ajustes;
use App\Services\Marca;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdministracionControlTest extends TestCase
{
    use RefreshDatabase;

    public function test_solo_superadministracion_puede_verificar_las_bases_por_separado(): void
    {
        config(['database.connections.auditoria' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '',
        ]]);
        $ruta = route('admin.configuracion.bases.verificar');
        $this->actingAs(User::factory()->create(['rol' => User::ROLE_GERENTE]))
            ->postJson($ruta)->assertForbidden();

        $this->actingAs(User::factory()->create(['rol' => User::ROLE_SUPER_ADMIN]));
        $this->post($ruta)->assertRedirect(route('admin.configuracion.index').'#bases-de-datos')
            ->assertSessionHas('estado_bases.conexiones', ['Base principal' => true, 'Base de auditoría' => false]);
        $this->get(route('admin.configuracion.index'))->assertOk()
            ->assertSee('Verificar conexión')->assertSee('Sin respuesta de lectura');

        \Illuminate\Support\Facades\Schema::connection('auditoria')->create('registro_auditoria', fn ($tabla) => $tabla->id());
        $this->post($ruta)->assertSessionHas('estado_bases.conexiones', ['Base principal' => true, 'Base de auditoría' => true]);
    }

    public function test_superadministrador_crea_usuarios_y_protege_su_propio_acceso(): void
    {
        $admin = User::factory()->create(['rol' => User::ROLE_SUPER_ADMIN, 'activo' => true]);
        $datos = [
            'name' => 'Usuario de prueba', 'email' => 'operador@control.example', 'rol' => User::ROLE_VENDEDOR,
            'activo' => '1', 'password' => 'TemporalPrueba21!', 'password_confirmation' => 'TemporalPrueba21!',
        ];
        $this->actingAs($admin)->withSession(['auth.password_confirmed_at' => now()->timestamp])
            ->get(route('admin.usuarios.create'))->assertOk()->assertSee('Nuevo usuario');
        $this->post(route('admin.usuarios.store'), [...$datos, 'name' => 'Usuario 12'])
            ->assertSessionHasErrors('name');
        $this->post(route('admin.usuarios.store'), $datos)->assertRedirect(route('admin.usuarios.index'));
        $usuario = User::where('email', $datos['email'])->firstOrFail();
        $this->assertTrue($usuario->activo);
        $this->actingAs($usuario)->get(route('admin.usuarios.index'))->assertForbidden();
        $this->actingAs($admin)->put(route('admin.usuarios.update', $admin), [
            'name' => $admin->name, 'email' => $admin->email, 'rol' => User::ROLE_SUPER_ADMIN, 'activo' => '0',
        ])->assertSessionHasErrors('activo');
        $this->put(route('admin.usuarios.update', $usuario), [...$datos, 'name' => 'Nombre 4', 'password' => null])
            ->assertSessionHasErrors('name');
        $this->put(route('admin.usuarios.update', $usuario), [...$datos, 'activo' => '0', 'password' => null])
            ->assertRedirect(route('admin.usuarios.index'));
        auth()->logout();
        $this->post('/login', ['email' => $datos['email'], 'password' => $datos['password']])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_el_auditor_vuelve_al_panel_al_abrir_usuarios_desde_el_navegador(): void
    {
        $auditor = User::factory()->create(['rol' => User::ROLE_AUDITOR]);
        $usuarios = route('admin.usuarios.index');
        $inicio = route('admin.dashboard');
        $navegador = [
            'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
            'Sec-Fetch-Mode' => 'navigate',
        ];

        $this->get($usuarios, $navegador)->assertRedirect(route('login'));
        $this->post(route('login'), ['email' => $auditor->email, 'password' => 'password'], $navegador)
            ->assertRedirect($usuarios);
        $this->get($usuarios, $navegador)->assertRedirect($inicio);
        $this->get($inicio, $navegador)->assertOk()->assertSee('Esta sección no está disponible para tu cuenta.');
        $this->getJson($usuarios)->assertForbidden();
    }

    public function test_presencia_usa_identificadores_opacos_y_el_indicador_es_para_superadministradores(): void
    {
        config(['broadcasting.default' => 'reverb']);
        require base_path('routes/channels.php');
        $admin = User::factory()->create(['rol' => User::ROLE_SUPER_ADMIN, 'activo' => true]);
        $usuario = User::factory()->create(['activo' => true]);
        $inactivo = User::factory()->create(['activo' => false]);
        $datos = ['socket_id' => '123.456', 'channel_name' => 'presence-control.presencia'];
        $idPresencia = $usuario->getAuthIdentifierForBroadcasting();

        $this->postJson('/broadcasting/auth', $datos)->assertForbidden();
        $respuesta = $this->actingAs($usuario)->postJson('/broadcasting/auth', $datos)->assertOk();
        $this->assertSame(['user_id' => $idPresencia, 'user_info' => ['identificador' => $idPresencia]],
            json_decode($respuesta->json('channel_data'), true));
        $this->get(route('admin.usuarios.index'))->assertForbidden();

        $this->actingAs($admin)->get(route('admin.usuarios.index', ['buscar' => $usuario->email]))
            ->assertOk()->assertSee('data-presencia-usuario="'.$idPresencia.'"', false);
        $this->get(route('admin.usuarios.index', ['buscar' => $inactivo->email]))
            ->assertOk()->assertSee('Inactivo')->assertDontSee('data-presencia-usuario', false);
    }

    public function test_el_favicon_es_transparente_cuando_no_hay_logo_configurado(): void
    {
        $this->get(route('login'))->assertOk()->assertSee('rel="icon" href="/favicon.ico?v=1"', false);
        $favicon = $this->get(route('marca.favicon'))->assertOk()
            ->assertHeader('Content-Type', 'image/svg+xml')->assertSee('<svg', false);
        $this->get(route('marca.favicon'), ['If-None-Match' => $favicon->headers->get('ETag')])->assertStatus(304);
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
        $this->get(route('marca.favicon'))->assertOk()->assertHeader('Content-Type', 'image/png');
    }

    public function test_se_puede_volver_al_logo_predeterminado_y_recuperar_los_dos_ultimos_logos(): void
    {
        Storage::fake('local');
        $ruta = route('admin.configuracion.logo.seleccionar');
        $destino = route('admin.configuracion.index').'#marca';
        $this->actingAs(User::factory()->create(['rol' => User::ROLE_GERENTE]))
            ->putJson($ruta, ['logo_elegido' => 'predeterminado'])->assertForbidden();

        $this->actingAs(User::factory()->create(['rol' => User::ROLE_SUPER_ADMIN]));
        $perfil = app(Ajustes::class)->valores();
        $this->post(route('admin.configuracion.update'), [
            ...$perfil, '_method' => 'PUT', '_seccion' => 'marca', 'zoom' => 140,
            'logo' => UploadedFile::fake()->image('primero.png', 480, 240),
        ])->assertSessionHasNoErrors()->assertRedirect($destino);
        $primero = app(Marca::class)->archivo();

        $this->post(route('admin.configuracion.update'), [
            ...$perfil, '_method' => 'PUT', '_seccion' => 'marca', 'zoom' => 170,
            'logo' => UploadedFile::fake()->image('segundo.png', 250, 400),
        ])->assertSessionHasNoErrors()->assertRedirect($destino);
        $segundo = app(Marca::class)->archivo();
        $this->assertNotSame($primero, $segundo);
        Storage::disk('local')->assertExists([$primero, $segundo]);

        $this->put($ruta, ['logo_elegido' => 'predeterminado'])->assertRedirect($destino);
        $this->assertNull(app(Marca::class)->archivo());
        $this->assertSame(file_get_contents(resource_path('marca/control.png')), $this->get(route('marca.logo'))->getContent());
        $this->get(route('admin.configuracion.index'))->assertOk()->assertSee('Recuperar logo personalizado');

        $this->put($ruta, ['logo_elegido' => 'guardado'])->assertRedirect($destino);
        $this->assertSame($segundo, app(Marca::class)->archivo());
        $this->assertEquals(170, app(Ajustes::class)->valores()['zoom']);

        $this->put($ruta, ['logo_elegido' => 'anterior'])->assertRedirect($destino);
        $this->assertSame($primero, app(Marca::class)->archivo());
        $this->assertEquals(140, app(Ajustes::class)->valores()['zoom']);
        $this->put($ruta, ['logo_elegido' => 'anterior'])->assertRedirect($destino);
        $this->assertSame($segundo, app(Marca::class)->archivo());
        $this->assertEquals(170, app(Ajustes::class)->valores()['zoom']);
    }

    public function test_ajustes_muestra_secciones_agrupadas_y_vuelve_a_la_seccion_guardada(): void
    {
        $this->actingAs(User::factory()->create(['rol' => User::ROLE_SUPER_ADMIN]));
        $this->get(route('admin.configuracion.index'))->assertOk()
            ->assertSee('aria-label="Navegación de ajustes"', false)
            ->assertSee('data-ajustes-panel="operacion"', false)
            ->assertSee('Vista previa de impresión')
            ->assertSee('Hoja de reporte')
            ->assertSee('Comprobante de venta')
            ->assertSeeInOrder(['>General</p>', '>Operación</p>', '>Administración</p>', '>Integraciones</p>'], false);

        $perfil = app(Ajustes::class)->valores();
        $this->put(route('admin.configuracion.update'), [...$perfil, '_seccion' => 'operacion', 'minimo' => 8])
            ->assertRedirect(route('admin.configuracion.index').'#operacion');
        $this->assertEquals(8, app(Ajustes::class)->valores()['minimo']);
        $this->get(route('admin.configuracion.modulos.index'))->assertOk()
            ->assertSee('aria-current="page"', false)->assertSee('Módulos');
    }

    public function test_la_apariencia_aplica_temas_globales_y_valida_colores_personalizados(): void
    {
        $admin = User::factory()->create(['rol' => User::ROLE_SUPER_ADMIN]);
        $operador = User::factory()->create(['rol' => User::ROLE_VENDEDOR]);
        $guardar = route('admin.configuracion.apariencia');
        $css = route('admin.apariencia.estilos');
        $volver = route('admin.configuracion.index').'#apariencia';

        $this->actingAs($operador)->put($guardar, ['tema_panel' => 'esmeralda'])->assertForbidden();
        $this->get($css)->assertOk()->assertSee('--panel-top-fondo:#ffffff', false);
        $this->actingAs($admin)->get(route('admin.configuracion.index'))->assertOk()
            ->assertSee('Apariencia del panel')->assertSee('Azul Corporativo')->assertSee('Personalizado');
        $this->put($guardar, ['tema_panel' => 'esmeralda', 'boton' => '#000000'])->assertRedirect($volver);
        $this->actingAs($operador)->get($css)->assertOk()
            ->assertHeader('Content-Type', 'text/css; charset=UTF-8')
            ->assertSee('--panel-top-fondo:#065f46', false)
            ->assertSee('--panel-lateral-fondo:#064e3b', false)
            ->assertSee('--panel-boton:#047857', false);

        $this->actingAs($admin)->put($guardar, ['tema_panel' => 'personalizado', 'panel_superior' => 'red'])
            ->assertSessionHasErrors(['panel_superior', 'panel_lateral']);
        $this->put($guardar, ['tema_panel' => 'personalizado', 'panel_superior' => '#fafafa', 'panel_lateral' => '#202020'])
            ->assertRedirect($volver);
        $estilos = $this->get($css)->assertOk()
            ->assertSee('--panel-top-fondo:#fafafa', false)
            ->assertSee('--panel-lateral-fondo:#202020', false)
            ->assertSee('--panel-lateral-texto:#ffffff', false)
            ->assertSee('--panel-boton:#1d4ed8', false);
        $this->get($css, ['If-None-Match' => $estilos->headers->get('ETag')])->assertStatus(304);

        Cache::put(Ajustes::CACHE, ['tema_panel' => 'blanco', 'panel_superior' => '#ffffff', 'panel_lateral' => '#ffffff'], 3600);
        app()->forgetInstance(Marca::class);
        $this->actingAs($operador)->get(route('admin.dashboard'))->assertOk()
            ->assertSee('<style>.panel-tema{--panel-top-fondo:#fafafa;', false)
            ->assertSee('--panel-lateral-fondo:#202020', false);
        $this->get($css)->assertOk()->assertSee('--panel-lateral-fondo:#202020', false);

        $this->travel(61)->minutes();
        app()->forgetInstance(Marca::class);
        $this->actingAs($operador)->get(route('admin.dashboard'))->assertOk()
            ->assertSee('<style>.panel-tema{--panel-top-fondo:#fafafa;', false)
            ->assertSee('--panel-lateral-fondo:#202020', false)
            ->assertDontSee('/admin/apariencia.css', false);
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

    public function test_las_listas_y_reportes_aplican_el_mismo_periodo_y_busqueda(): void
    {
        $almacen = Almacenes::create(['nombre' => 'Mostrador', 'ubicacion' => 'El Alto']);
        $categoria = Categorias::create(['nombre' => 'Papelería']);
        $producto = Productos::create(['nombre' => 'Archivador', 'precio' => 15, 'categoria_id' => $categoria->id, 'sku' => 'KAR-01']);
        $identidad = \App\Models\Identidades::create(['nombre' => 'CI']);
        $datos = ['identidad_id' => $identidad->id, 'numero_documento' => '920011', 'nombre' => 'Alto Horizonte'];
        $proveedor = \App\Models\Proveedores::create($datos);
        $cliente = \App\Models\Clientes::create($datos);
        $this->actingAs(User::factory()->create(['rol' => User::ROLE_SUPER_ADMIN, 'almacen_id' => $almacen->id]));

        foreach (['2026-12-16 23:59:59', '2026-12-17 00:00:00'] as $indice => $fecha) {
            $comprobante = ['tipo_comprobante' => 1, 'serie' => ['DENTRO', 'FUERA'][$indice], 'correlativo' => 1,
                'fecha' => $fecha, 'almacen_id' => $almacen->id, 'total' => 15];
            $compra = Compras::create([...$comprobante, 'proveedor_id' => $proveedor->id]);
            Ventas::create([...$comprobante, 'cliente_id' => $cliente->id]);
            Inventarios::insert(['producto_id' => $producto->id, 'almacen_id' => $almacen->id,
                'inventariable_type' => Compras::class, 'inventariable_id' => $compra->id, 'detalle' => $comprobante['serie'],
                'cantidad_entrada' => 1, 'cantidad_balance' => $indice + 1, 'created_at' => $fecha, 'updated_at' => $fecha]);
        }

        $periodo = ['desde' => '2026-12-16', 'hasta' => '2026-12-16'];
        foreach (['compras' => 'admin.compras.index', 'ventas' => 'admin.ventas.index', 'kardex' => 'admin.inventarios.kardex'] as $reporte => $ruta) {
            $filtros = $reporte === 'kardex' ? [...$periodo, 'producto' => $producto->id] : [...$periodo, 'buscar' => 'Horizonte'];
            $this->get(route($ruta, $filtros))->assertOk()->assertSee('1 registro coincide')->assertSee('DENTRO')->assertDontSee('FUERA');
            $this->get(route('admin.reportes.indice', ['reporte' => $reporte, 'formato' => 'imprimir', ...$filtros]))
                ->assertOk()->assertSee('1 registros')->assertSee('DENTRO')->assertDontSee('FUERA');
        }
        $this->get(route('admin.ventas.index', [...$periodo, 'buscar' => 'Inexistente']))->assertOk()->assertSee('0 registros coinciden');
    }

    public function test_genera_el_pdf_del_kardex_con_2500_movimientos(): void
    {
        $almacen = Almacenes::create(['nombre' => 'Mostrador QA', 'ubicacion' => 'El Alto']);
        $categoria = Categorias::create(['nombre' => 'Papelería QA']);
        $producto = Productos::create(['nombre' => 'Archivador de presentación tamaño oficio',
            'precio' => 15, 'categoria_id' => $categoria->id, 'sku' => 'KAR-01']);
        $usuario = User::factory()->create(['rol' => User::ROLE_VENDEDOR, 'activo' => true, 'almacen_id' => $almacen->id]);
        $ahora = now();
        $movimiento = [
            'producto_id' => $producto->id, 'almacen_id' => $almacen->id,
            'inventariable_type' => Compras::class, 'inventariable_id' => 1,
            'detalle' => 'Entrada por recepción de una orden de compra de demostración',
            'cantidad_entrada' => 1, 'costo_balance' => 4.5, 'created_at' => $ahora, 'updated_at' => $ahora,
        ];
        foreach (array_chunk(range(1, 2500), 100) as $saldos) {
            Inventarios::insert(array_map(fn ($saldo) => [...$movimiento,
                'cantidad_balance' => $saldo, 'total_balance' => $saldo * 4.5], $saldos));
        }

        $pdf = $this->actingAs($usuario)->get(route('admin.reportes.indice', [
            'reporte' => 'kardex', 'formato' => 'pdf',
        ]))->assertOk()->assertHeader('Content-Type', 'application/pdf')->getContent();

        $this->assertStringStartsWith('%PDF-', $pdf);
        $this->assertGreaterThan(1, preg_match_all('/\/Type\s*\/Page\b/', $pdf));
    }

    public function test_solo_superadministracion_puede_abrir_y_modificar_ajustes_globales(): void
    {
        $factor = FactoresEstacionales::create(['nombre_evento' => 'Temporada QA', 'multiplicador_demanda' => 1.5]);
        $valores = app(Ajustes::class)->valores();
        $ruta = route('admin.configuracion.index');

        foreach (array_diff(array_keys(User::roles()), [User::ROLE_SUPER_ADMIN]) as $rol) {
            $this->actingAs(User::factory()->create(['rol' => $rol]))
                ->withSession(['auth.password_confirmed_at' => now()->timestamp]);
            $this->get($ruta)->assertForbidden();
            $this->get(route('admin.configuracion.logo-original'))->assertForbidden();
            $this->put(route('admin.configuracion.update'), [...$valores, 'nombre' => 'Cambio fuera del rol'])->assertForbidden();
            $this->put(route('admin.configuracion.factor', $factor), ['multiplicador_demanda' => 2, 'estado' => 'activo'])
                ->assertForbidden();
            $this->get(route('admin.dashboard'))->assertOk()->assertDontSee('href="'.$ruta.'"', false);
        }

        $this->assertSame($valores['nombre'], app(Ajustes::class)->valores()['nombre']);
        $this->assertSame(1.5, $factor->fresh()->multiplicador_demanda);

        $this->actingAs(User::factory()->create(['rol' => User::ROLE_GERENTE]))
            ->get(route('admin.categorias.create'))->assertOk();
    }

    public function test_menu_consultas_y_exportaciones_respetan_la_funcion_del_usuario(): void
    {
        $this->actingAs(User::factory()->create(['rol' => User::ROLE_VENDEDOR]));
        $dashboard = $this->get(route('admin.dashboard'))->assertOk()
            ->assertSee('Ventas netas del mes')->assertDontSee('Compras netas del mes');
        foreach (['compras', 'proveedores', 'transferencias'] as $modulo) {
            $ruta = route('admin.'.$modulo.'.index');
            $dashboard->assertDontSee('href="'.$ruta.'"', false);
            $this->get($ruta)->assertForbidden();
        }
        $this->get(route('admin.reportes.indice', ['reporte' => 'compras', 'formato' => 'imprimir']))->assertForbidden();
        $this->get(route('admin.ventas.index'))->assertOk()->assertSee(route('admin.ventas.create'));
        $this->get(route('admin.clientes.index'))->assertOk()->assertDontSee(route('admin.clientes.create'));

        $this->actingAs(User::factory()->create(['rol' => User::ROLE_COMPRADOR]));
        $this->get(route('admin.compras.index'))->assertOk()->assertSee(route('admin.compras.create'));
        $this->get(route('admin.ventas.index'))->assertForbidden();
        $this->get(route('admin.reportes.indice', ['reporte' => 'ventas', 'formato' => 'imprimir']))->assertForbidden();

        $this->actingAs(User::factory()->create(['rol' => User::ROLE_AUDITOR]));
        foreach (['compras', 'ventas', 'transferencias'] as $modulo) {
            $this->get(route('admin.'.$modulo.'.index'))->assertOk()->assertDontSee(route('admin.'.$modulo.'.create'));
            $this->get(route('admin.'.$modulo.'.create'))->assertForbidden();
        }
        $this->get(route('admin.reportes.indice', ['reporte' => 'ventas', 'formato' => 'imprimir']))->assertOk();
    }
}
