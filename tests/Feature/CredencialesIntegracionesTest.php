<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Ajustes;
use App\Services\CredencialesIntegraciones;
use App\Services\Marca;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CredencialesIntegracionesTest extends TestCase
{
    use RefreshDatabase;

    public function test_confirmacion_de_api_muestra_la_marca_y_caduca_sin_cambiar_otro_destino(): void
    {
        $admin = User::factory()->create(['rol' => User::ROLE_SUPER_ADMIN]);
        $gerente = User::factory()->create(['rol' => User::ROLE_GERENTE]);
        $confirmar = route('admin.configuracion.credenciales.confirmar');
        $pantalla = route('admin.configuracion.credenciales.index');
        $otroDestino = route('admin.usuarios.edit', $gerente);
        $ajustes = app(Ajustes::class);
        $datos = [...$ajustes->valores(), 'empresa' => 'Empresa QA', 'mostrar_logo' => true, 'logo_panel' => true];
        $ajustes->guardar($datos);

        $this->actingAs($gerente)->get($confirmar)->assertForbidden();
        $this->post($confirmar, ['password' => 'password'])->assertForbidden();
        $this->actingAs($admin)->withSession(['url.intended' => $otroDestino]);
        $this->get($pantalla)->assertRedirect($confirmar);
        $pagina = $this->get($confirmar)->assertOk()->assertHeader('Cache-Control', 'no-store, private')
            ->assertSee('id="confirmar-credenciales"', false)->assertSee('Logo de Empresa QA')
            ->assertSee(route('admin.configuracion.index'), false);
        $this->assertStringContainsString("script-src 'nonce-", $pagina->headers->get('Content-Security-Policy'));
        $this->assertSame(1, preg_match_all('/<script\b/i', $pagina->getContent()));

        $this->post($confirmar, ['password' => 'incorrecta'])->assertRedirect($confirmar)
            ->assertSessionHasErrors('password')->assertSessionMissing('_old_input.password');
        $this->get($confirmar)->assertSee('La contraseña no coincide.');
        $this->get($pantalla)->assertRedirect($confirmar);

        $this->post($confirmar, ['password' => 'password'])->assertRedirect($pantalla)
            ->assertSessionHas('url.intended', $otroDestino);
        $this->get($pantalla)->assertOk()->assertSee('Empresa QA');
        $this->travel(301)->seconds();
        $this->get($pantalla)->assertRedirect($confirmar);

        $ajustes->guardar([...$datos, 'logo_panel' => false]);
        $this->app->forgetInstance(Marca::class);
        $this->get($confirmar)->assertSee('Empresa QA')->assertDontSee('/marca/logo.png');
    }

    public function test_clave_cifrada_sin_exposicion_en_html_validacion_auditoria_y_reemplazo(): void
    {
        $admin = User::factory()->create(['rol' => User::ROLE_SUPER_ADMIN]);
        $gerente = User::factory()->create(['rol' => User::ROLE_GERENTE]);
        $pantalla = route('admin.configuracion.credenciales.index');
        $guardar = route('admin.configuracion.credenciales.update', 'gemini');
        $datos = ['activo' => '1', 'modelo' => 'gemini-3.5-flash-lite', 'secreto' => 'clave-simulada-9f85'];
        $this->actingAs($gerente)->get($pantalla)->assertForbidden();
        $this->put($guardar, $datos)->assertForbidden();
        $this->actingAs($admin)->get($pantalla)->assertRedirect(route('admin.configuracion.credenciales.confirmar'));
        $this->putJson($guardar, $datos)->assertStatus(423);
        $this->withSession(['auth.password_confirmed_at' => now()->timestamp]);
        $this->from($pantalla)->put($guardar, array_replace($datos, ['modelo' => 'inválido']))
            ->assertRedirect($pantalla)->assertSessionHasErrors('modelo')->assertSessionMissing('_old_input.secreto');
        $this->from($pantalla)->put($guardar, array_replace($datos, ['secreto' => 'texto con espacios']))
            ->assertRedirect($pantalla)->assertSessionHasErrors([
                'secreto' => 'Pega solo la clave API de Gemini en una línea. El texto que ingresaste contiene espacios o caracteres que no forman parte de la clave.',
            ])->assertSessionMissing('_old_input.secreto');
        $this->assertDatabaseMissing('credenciales_integraciones', ['servicio' => 'gemini']);
        $clavePegada = "\u{FEFF}GEMINI_API_KEY = \"\u{00A0}{$datos['secreto']}\u{200B}\"\r\n";
        $this->put($guardar, array_replace($datos, ['secreto' => $clavePegada]))->assertRedirect($pantalla);

        $cifrado = DB::table('credenciales_integraciones')->where('servicio', 'gemini')->value('secreto');
        $this->assertNotEmpty($cifrado);
        $this->assertStringNotContainsString($datos['secreto'], $cifrado);
        $this->assertStringNotContainsString($datos['secreto'], DB::table('auditoria_pendiente')
            ->where('modulo_afectado', 'credenciales_integraciones')->sole()->valores_nuevos);
        $pagina = $this->get($pantalla)->assertOk()->assertHeader('Cache-Control', 'no-store, private')
            ->assertSee('Clave configurada')->assertDontSee($datos['secreto'])->assertDontSee($cifrado);
        $scripts = $pagina->headers->get('Content-Security-Policy');
        $this->assertMatchesRegularExpression("/script-src 'nonce-[A-Za-z0-9]+';/", $scripts);
        $this->assertStringContainsString("connect-src 'self'", $scripts);
        $this->assertSame(1, preg_match_all('/<script\b/i', $pagina->getContent()));
        $pagina->assertSee('id="confirmar-accion-credenciales"', false);
        $pagina->assertSee('id="logo-sidebar"', false)->assertSee('Menú principal');

        $this->put($guardar, array_replace($datos, ['secreto' => '']))->assertRedirect($pantalla);
        $this->assertSame($cifrado, DB::table('credenciales_integraciones')->where('servicio', 'gemini')->value('secreto'));
        Http::preventStrayRequests();
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response([], 503)]);
        $prueba = route('admin.configuracion.credenciales.gemini.probar');
        $this->actingAs($gerente)->post($prueba)->assertForbidden();
        $this->actingAs($admin)->post($prueba)->assertRedirect($pantalla.'#gemini');
        Http::assertSent(fn ($solicitud) => $solicitud->hasHeader('x-goog-api-key', $datos['secreto']));

        $this->delete(route('admin.configuracion.credenciales.restablecer', 'gemini'), ['confirmar' => '1'])
            ->assertRedirect($pantalla);
        $this->assertDatabaseMissing('credenciales_integraciones', ['servicio' => 'gemini']);
        $this->assertFalse(app(CredencialesIntegraciones::class)->enAjustes('gemini')['clave_guardada_en_panel']);
    }

    public function test_politica_de_inventario_se_aplica_a_tokens_emitidos_y_a_la_emision_nueva(): void
    {
        $admin = User::factory()->create(['rol' => User::ROLE_SUPER_ADMIN]);
        $cuenta = User::factory()->create(['rol' => User::ROLE_BODEGUERO]);
        $token = $cuenta->createToken('Prueba', ['inventario:leer', 'conteos:registrar'], now()->addDay())->plainTextToken;
        $this->actingAs($admin)->withSession(['auth.password_confirmed_at' => now()->timestamp])
            ->put(route('admin.configuracion.credenciales.update', 'inventario'), [
                'conteos' => '0', 'roles' => [User::ROLE_BODEGUERO],
            ])->assertRedirect();
        $this->actingAs($cuenta)->post(route('admin.integraciones.store'), [
            'nombre' => 'Otro token', 'dias' => 10, 'conteos' => '1',
        ])->assertForbidden();
        auth('web')->forgetUser();
        $this->withToken($token)->getJson(route('api.inventario.almacenes'))->assertOk();
        $this->withToken($token)->postJson(route('api.inventario.conteos'))->assertForbidden();
        $this->assertDatabaseHas('estado_integraciones', ['servicio' => 'inventario', 'conectado' => true]);
    }

    public function test_prueba_gemini_usa_solo_la_clave_guardada_y_muestra_un_resultado_seguro(): void
    {
        $admin = User::factory()->create(['rol' => User::ROLE_SUPER_ADMIN]);
        $gerente = User::factory()->create(['rol' => User::ROLE_GERENTE]);
        $probar = route('admin.configuracion.credenciales.gemini.probar');
        $pantalla = route('admin.configuracion.credenciales.index');
        config(['services.gemini.key' => null]);

        Http::preventStrayRequests();
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::sequence()
                ->push(['candidates' => [['content' => ['parts' => [['text' => 'OK']]]]]])
                ->push(['error' => ['message' => 'dato interno', 'details' => [['reason' => 'API_KEY_INVALID']]]], 400)
                ->push([], 429),
        ]);

        $this->actingAs($gerente)->post($probar)->assertForbidden();
        $this->actingAs($admin)->post($probar)->assertRedirect(route('admin.configuracion.credenciales.confirmar'));
        $this->withSession(['auth.password_confirmed_at' => now()->timestamp]);
        $this->post($probar)->assertRedirect($pantalla.'#gemini')->assertSessionHas('prueba_gemini.ok', false);
        $this->get($pantalla)->assertSee('Sin configurar');
        Http::assertNothingSent();

        $this->put(route('admin.configuracion.credenciales.update', 'gemini'), [
            'activo' => '1', 'modelo' => 'gemini-3.5-flash-lite', 'secreto' => 'clave-simulada-guardada',
        ])->assertSessionHas('status', 'Clave de Gemini guardada. Puedes verificarla con Probar conexión.');
        $this->get($pantalla)->assertOk()->assertSee('Guardada en Ajustes')->assertSee('Probar conexión')->assertSee('Por verificar');
        $this->post($probar, ['secreto' => 'clave-escrita-sin-guardar', 'modelo' => 'modelo-sin-guardar'])
            ->assertRedirect($pantalla.'#gemini')->assertSessionHas('prueba_gemini.ok', true);
        $this->get($pantalla)->assertSee('Conexión correcta')->assertSee('Conectado')->assertDontSee('clave-simulada-guardada');
        $this->get($pantalla)->assertSee('Última comprobación')->assertSee('Conectado');
        $this->post($probar)->assertSessionHas('prueba_gemini.mensaje', 'Google rechazó la clave. Reemplázala en Ajustes y vuelve a probar.');
        $this->get($pantalla)->assertSee('Error de conexión')->assertDontSee('dato interno');
        $this->post($probar)->assertSessionHas('prueba_gemini.mensaje', 'Gemini indicó un límite de cuota o facturación. Revisa tu proyecto en Google AI Studio.');
        Http::assertSentCount(3);
        Http::assertSent(fn ($solicitud) => $solicitud->hasHeader('x-goog-api-key', 'clave-simulada-guardada')
            && str_ends_with($solicitud->url(), '/gemini-3.5-flash-lite:generateContent')
            && $solicitud['contents'] === [['parts' => [['text' => 'Responde únicamente con la palabra OK.']]]]);
        $this->put(route('admin.configuracion.credenciales.update', 'gemini'), [
            'activo' => '1', 'modelo' => 'gemini-3.5-flash-lite', 'secreto' => 'clave-nueva-por-verificar',
        ])->assertRedirect($pantalla);
        $this->get($pantalla)->assertSee('Por verificar')->assertDontSee('Error de conexión');
    }

    public function test_google_consume_el_cliente_configurado_en_ajustes(): void
    {
        $admin = User::factory()->create(['rol' => User::ROLE_SUPER_ADMIN]);
        $cliente = 'cliente-qa.apps.googleusercontent.com';
        $this->actingAs($admin)->withSession(['auth.password_confirmed_at' => now()->timestamp])
            ->put(route('admin.configuracion.credenciales.update', 'google'), [
                'activo' => '1', 'cliente' => $cliente, 'secreto' => 'secreto-qa',
            ])->assertRedirect();
        auth('web')->forgetUser();
        $respuesta = $this->get(route('google.iniciar'))->assertRedirect();
        parse_str(parse_url($respuesta->headers->get('Location'), PHP_URL_QUERY) ?? '', $consulta);
        $this->assertSame($cliente, $consulta['client_id']);
        $this->assertArrayNotHasKey('client_secret', $consulta);
    }

    public function test_gemini_conserva_la_clave_y_la_comprobacion_al_cambiar_de_estado(): void
    {
        $admin = User::factory()->create(['rol' => User::ROLE_SUPER_ADMIN]);
        $pantalla = route('admin.configuracion.credenciales.index');
        $guardar = route('admin.configuracion.credenciales.update', 'gemini');
        $reemplazar = route('admin.configuracion.credenciales.gemini.clave');
        $opciones = ['activo' => '1', 'modelo' => 'gemini-3.5-flash-lite'];
        $clave = 'clave-simulada-persistente';
        $credenciales = app(CredencialesIntegraciones::class);

        $this->actingAs($admin)->withSession(['auth.password_confirmed_at' => now()->timestamp])
            ->put($guardar, [...$opciones, 'secreto' => $clave])->assertRedirect($pantalla);
        $cifrado = DB::table('credenciales_integraciones')->where('servicio', 'gemini')->value('secreto');
        DB::table('estado_integraciones')->insert([
            'servicio' => 'gemini', 'huella' => $credenciales->huellaEstado('gemini', huellaAnterior: true),
            'conectado' => true, 'detalle' => 'Conexión previamente comprobada.', 'comprobado_at' => now(),
        ]);

        $this->put($guardar, [...$opciones, 'activo' => '0'])->assertRedirect($pantalla);
        $this->put($guardar, $opciones)->assertRedirect($pantalla)
            ->assertSessionHas('status', 'Ajustes de Gemini guardados. Se conservó la clave configurada.');
        $pagina = $this->get($pantalla)->assertOk()->assertSee('Conectado')->assertSee('Reemplazar clave API')
            ->assertDontSee($clave);
        preg_match('/<form[^>]*action="'.preg_quote($guardar, '/').'".*?<\/form>/s', $pagina->getContent(), $formulario);
        $this->assertNotEmpty($formulario);
        $this->assertStringNotContainsString('name="secreto"', $formulario[0]);

        $this->patch($reemplazar, ['secreto' => $clave])->assertRedirect($pantalla.'#gemini')
            ->assertSessionHas('status', 'Esa clave ya estaba guardada. Puedes seguir usándola.');
        $this->assertSame($cifrado, DB::table('credenciales_integraciones')->where('servicio', 'gemini')->value('secreto'));
        $this->get($pantalla)->assertSee('Conectado');

        $this->patch($reemplazar, ['secreto' => 'clave-simulada-nueva'])->assertRedirect($pantalla.'#gemini');
        $this->assertSame('clave-simulada-nueva', $credenciales->valores('gemini')['secreto']);
        $this->assertSame($opciones['modelo'], $credenciales->enAjustes('gemini')['modelo']);
        $this->assertTrue($credenciales->enAjustes('gemini')['activo']);
        $this->get($pantalla)->assertSee('Por verificar')->assertDontSee('Conectado');
    }
}
