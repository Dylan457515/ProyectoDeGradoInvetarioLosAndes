<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Mailer;
use Illuminate\Mail\Message;
use Illuminate\Mail\SentMessage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Mockery;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

class CorreoSalienteTest extends TestCase
{
    use RefreshDatabase;

    public function test_el_remitente_se_configura_con_permiso_y_la_clave_se_cifra(): void
    {
        $pagina = route('admin.configuracion.correo.index');
        $guardar = route('admin.configuracion.correo.guardar');
        $datos = ['remitente' => 'smtp.qa@gmail.com', 'nombre' => 'Control QA', 'activo' => 1, 'secreto' => 'abcd efgh ijkl mnop'];
        $this->actingAs(User::factory()->create(['rol' => User::ROLE_GERENTE]));
        $this->get($pagina)->assertForbidden();
        $this->put($guardar, $datos)->assertForbidden();

        $this->actingAs(User::factory()->create(['rol' => User::ROLE_SUPER_ADMIN]));
        $this->get(route('admin.configuracion.index'))->assertOk()->assertSee('data-menu-cuenta', false);
        $this->get($pagina)->assertRedirect(route('password.confirm'));
        $this->putJson($guardar, $datos)->assertStatus(423);

        $this->withSession(['auth.password_confirmed_at' => now()->timestamp])
            ->from(route('password.confirm.estado'))->put($guardar, [...$datos, 'secreto' => 'clave-no-valida'])
            ->assertRedirect($pagina)
            ->assertSessionHasErrors('secreto')->assertSessionMissing('_old_input.secreto');
        $this->put($guardar, $datos)->assertRedirect($pagina);
        $secreto = DB::table('credenciales_integraciones')->where('servicio', 'correo')->value('secreto');
        $this->assertSame('abcdefghijklmnop', decrypt($secreto, false));
        $this->get($pagina)->assertOk()->assertSee('Clave configurada')->assertSee('Pendiente de prueba')
            ->assertSee('data-menu-cuenta', false)->assertSee('src="data:image/svg+xml,', false)->assertDontSee('ui-avatars.com')
            ->assertSee('Cambiar contraseña de aplicación')->assertSee('Ir a la prueba de correo')
            ->assertDontSee($secreto)->assertDontSee('abcdefghijklmnop');

        $this->getJson(route('password.confirm.estado'), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()->assertExactJson(['vigente' => true])->assertSessionHas('_previous.url', $pagina);
        $this->get(route('password.confirm.estado'))->assertRedirect(route('admin.dashboard'));

        $this->from(route('password.confirm.estado'))->post(route('admin.configuracion.correo.probar'), ['destino' => 'invalid'])
            ->assertRedirect($pagina)->assertSessionHasErrors('destino');

        $this->put($guardar, [...$datos, 'secreto' => ''])->assertRedirect($pagina);
        $this->assertSame($secreto, DB::table('credenciales_integraciones')->where('servicio', 'correo')->value('secreto'));
        $this->from($pagina)->put($guardar, [...$datos, 'remitente' => 'otro@gmail.com', 'secreto' => ''])->assertSessionHasErrors('secreto');
    }

    public function test_la_prueba_envia_con_la_configuracion_guardada_y_audita_el_resultado(): void
    {
        $admin = User::factory()->create(['rol' => User::ROLE_SUPER_ADMIN]);
        $pagina = route('admin.configuracion.correo.index');
        $probar = route('admin.configuracion.correo.probar');
        $this->actingAs($admin)->withSession(['auth.password_confirmed_at' => now()->timestamp])
            ->put(route('admin.configuracion.correo.guardar'), [
                'remitente' => 'avisos.qa@gmail.com', 'activo' => 1, 'secreto' => 'abcdefghijklmnop',
            ])->assertRedirect($pagina);

        $mailer = Mockery::mock(Mailer::class);
        Mail::shouldReceive('build')->twice()->withArgs(fn ($config) =>
            $config['host'] === 'smtp.gmail.com' && $config['port'] === 587 && $config['require_tls']
            && $config['username'] === 'avisos.qa@gmail.com' && $config['password'] === 'abcdefghijklmnop')->andReturn($mailer);
        $mailer->shouldReceive('raw')->once()->andReturnUsing(function ($texto, $configurar) {
            $mensaje = Mockery::mock(Message::class);
            $mensaje->shouldReceive('from')->once()->with('avisos.qa@gmail.com', Mockery::type('string'))->andReturnSelf();
            $mensaje->shouldReceive('to')->once()->with('prueba.qa@gmail.com')->andReturnSelf();
            $mensaje->shouldReceive('subject')->once()->with('Prueba de correo saliente')->andReturnSelf();
            $configurar($mensaje);
            return Mockery::mock(SentMessage::class);
        });
        $mailer->shouldReceive('raw')->once()->andThrow(new TransportException('diagnostico-smtp-reservado', 535));

        $this->post($probar, ['destino' => 'prueba.qa@gmail.com'])->assertRedirect($pagina);
        $this->get($pagina)->assertSee('Gmail aceptó la última prueba')->assertSee('Destino de la prueba: prueba.qa@gmail.com');
        $this->get($pagina)->assertDontSee('Destino de la prueba: prueba.qa@gmail.com')
            ->assertSee('name="destino" type="email" maxlength="254" value=""', false);
        $this->post($probar, ['destino' => 'prueba.qa@gmail.com'])->assertRedirect($pagina);
        $this->get($pagina)->assertSee('Última prueba fallida')->assertSee('Gmail rechazó el acceso')
            ->assertDontSee('diagnostico-smtp-reservado');
        $registros = DB::table('auditoria_pendiente')->where('tipo_evento', 'prueba_envio')->orderBy('id')->pluck('valores_nuevos');
        $this->assertSame([true, false], $registros->map(fn ($valor) => json_decode($valor, true)['aceptado'])->all());
        $this->assertStringNotContainsString('prueba.qa@gmail.com', $registros->implode(','));
    }
}
