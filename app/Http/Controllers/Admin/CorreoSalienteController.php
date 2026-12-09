<?php

namespace App\Http\Controllers\Admin;

use App\Http\Responses\PantallaSensible;
use App\Services\Auditoria;
use App\Services\CorreoSaliente;
use App\Services\CredencialesIntegraciones;
use App\Services\EstadoIntegraciones;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class CorreoSalienteController
{
    public function index(CredencialesIntegraciones $credenciales, EstadoIntegraciones $estados)
    {
        $ajustes = $credenciales->enAjustes('correo');
        $estado = $estados->consultar('correo', $ajustes);
        $nonce = Str::random(32);

        return PantallaSensible::mostrar(view('admin.configuracion.correo', compact('ajustes', 'estado', 'nonce')), $nonce);
    }

    public function guardar(Request $request, CredencialesIntegraciones $credenciales, Auditoria $auditoria)
    {
        $datos = $this->validar($request, [
            'remitente' => ['required', 'email:rfc', 'max:254', 'regex:/@gmail\.com$/i'],
            'nombre' => ['nullable', 'string', 'max:100', 'not_regex:/[\x00-\x1F\x7F]/'],
            'activo' => ['required', 'boolean'],
            'secreto' => ['nullable', 'string', 'max:40', 'regex:/\A(?:[a-zA-Z] *){16}\z/'],
        ], [
            'remitente.regex' => 'Ingresa una cuenta terminada en @gmail.com.',
            'secreto.regex' => 'Copia las 16 letras que genera Google en «Contraseñas de aplicación». Puedes pegarlas con espacios.',
        ]);

        Cache::lock('configuracion-correo', 15)->block(4, fn () => DB::transaction(function () use ($request, $credenciales, $auditoria, $datos) {
            $anterior = $credenciales->enAjustes('correo');
            $remitente = strtolower($datos['remitente']);
            $clave = isset($datos['secreto']) ? str_replace(' ', '', $datos['secreto']) : null;
            if (!$clave && (!$anterior['clave_configurada'] || $anterior['remitente'] !== $remitente)) {
                throw ValidationException::withMessages(['secreto' => 'Ingresa la contraseña de aplicación de este remitente.'])
                    ->redirectTo(route('admin.configuracion.correo.index'));
            }
            $cambioClave = $credenciales->guardar('correo', [
                'remitente' => $remitente, 'nombre' => $datos['nombre'] ?? '', 'activo' => (bool) $datos['activo'],
            ], $clave);
            $this->registrar($request, $auditoria, 'actualizacion', [
                'envio_activo' => (bool) $datos['activo'], 'clave_reemplazada' => $cambioClave,
            ]);
        }));

        return to_route('admin.configuracion.correo.index')->with('status', 'Configuración de correo guardada.');
    }

    public function probar(Request $request, CorreoSaliente $correo, CredencialesIntegraciones $credenciales,
        EstadoIntegraciones $estados, Auditoria $auditoria)
    {
        $datos = $this->validar($request, ['destino' => 'required|email:rfc|max:254']);
        $ajustes = $credenciales->enAjustes('correo');
        if (!$ajustes['clave_configurada'] || blank($ajustes['remitente'])) {
            throw ValidationException::withMessages(['destino' => 'Guarda el remitente y su contraseña de aplicación antes de probar el envío.'])
                ->redirectTo(route('admin.configuracion.correo.index'));
        }

        $resultado = true;
        $mensaje = 'Gmail aceptó el mensaje. Revisa la bandeja de entrada y la carpeta de spam del destinatario.';
        try {
            $correo->enviarPrueba($datos['destino']);
        } catch (DecryptException) {
            $resultado = false;
            $mensaje = 'Vuelve a guardar la contraseña de aplicación y repite la prueba.';
        } catch (TransportExceptionInterface $error) {
            $resultado = false;
            $mensaje = match ((int) $error->getCode()) {
                534, 535 => 'Gmail rechazó el acceso. Genera una contraseña de aplicación para el remitente. Si cambiaste la contraseña de Gmail, Google revocó las claves de aplicación anteriores.',
                550, 551, 553 => 'Gmail rechazó el envío. Revisa el correo de destino y la configuración del remitente.',
                default => 'No se pudo enviar la prueba. Revisa la conexión a internet del servidor e inténtalo de nuevo.',
            };
        }

        $estados->registrar('correo', $resultado, $mensaje);
        $this->registrar($request, $auditoria, 'prueba_envio', ['aceptado' => $resultado]);

        return to_route('admin.configuracion.correo.index')->with('correo_prueba', [
            'aceptado' => $resultado, 'destino' => $datos['destino'], 'mensaje' => $mensaje,
        ]);
    }

    private function validar(Request $request, array $reglas, array $mensajes = []): array
    {
        $validacion = Validator::make($request->all(), $reglas, $mensajes);
        if ($validacion->fails()) {
            throw (new ValidationException($validacion))->redirectTo(route('admin.configuracion.correo.index'));
        }

        return $validacion->validated();
    }

    private function registrar(Request $request, Auditoria $auditoria, string $evento, array $datos): void
    {
        $auditoria->registrar([
            'user_id' => $request->user()->id, 'almacen_id' => $request->user()->almacen_id,
            'tipo_evento' => $evento, 'modulo_afectado' => 'credenciales_integraciones',
            'valores_nuevos' => ['servicio' => 'correo', ...$datos],
        ]);
    }
}
