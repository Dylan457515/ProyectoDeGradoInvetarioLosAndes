<?php

namespace App\Http\Controllers\Admin;

use App\Http\Responses\PantallaSensible;
use App\Models\User;
use App\Services\Auditoria;
use App\Services\CredencialesIntegraciones;
use App\Services\EstadoIntegraciones;
use App\Services\Gemini;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class CredencialesController
{
    private const FORMATO_GEMINI = 'regex:/\A[A-Za-z0-9._+\/-]+={0,2}\z/';
    private const ERROR_FORMATO_GEMINI = 'Pega solo la clave API de Gemini en una línea. El texto que ingresaste contiene espacios o caracteres que no forman parte de la clave.';

    public function confirmar(): Response
    {
        $nonce = Str::random(32);

        return PantallaSensible::mostrar(view('admin.configuracion.confirmar-credenciales', ['nonce' => $nonce]), $nonce);
    }

    public function validarConfirmacion(Request $request)
    {
        $validacion = Validator::make($request->only('password'), [
            'password' => 'bail|required|string|current_password:web',
        ], [
            'password.required' => 'Escribe tu contraseña de Control.',
            'password.current_password' => 'La contraseña no coincide. Inténtalo de nuevo.',
        ]);

        if ($validacion->fails()) {
            return to_route('admin.configuracion.credenciales.confirmar')->withErrors($validacion);
        }

        $request->session()->put('auth.password_confirmed_at', Date::now()->unix());

        return to_route('admin.configuracion.credenciales.index');
    }

    public function index(CredencialesIntegraciones $credenciales, EstadoIntegraciones $estados)
    {
        $nonce = Str::random(32);
        $servicios = [];
        foreach (['gemini', 'google', 'captcha', 'inventario'] as $servicio) {
            $ajustes = $credenciales->enAjustes($servicio);
            $servicios[$servicio] = $ajustes + $estados->consultar($servicio, $ajustes);
        }

        return PantallaSensible::mostrar(view('admin.configuracion.credenciales', [
            'servicios' => $servicios,
            'roles' => User::roles(),
            'rolesInventario' => CredencialesIntegraciones::ROLES_INVENTARIO,
            'callbackGoogle' => config('services.google.redirect'),
            'nonce' => $nonce,
        ]), $nonce);
    }

    public function update(Request $request, string $servicio, CredencialesIntegraciones $credenciales, Auditoria $auditoria,
        EstadoIntegraciones $estados)
    {
        $reglaSecreto = ['nullable', 'string', 'max:2048', 'not_regex:/[\x00-\x20\x7F]/'];
        $reglas = match ($servicio) {
            'gemini' => [
                'activo' => 'required|boolean',
                'secreto' => ['bail', 'nullable', 'string', 'max:2048', self::FORMATO_GEMINI],
                'modelo' => ['required', 'regex:'.Gemini::MODELO],
            ],
            'google' => ['activo' => 'required|boolean', 'secreto' => $reglaSecreto,
                'cliente' => 'nullable|string|max:255|regex:/\A[A-Za-z0-9._-]+\.apps\.googleusercontent\.com\z/'],
            'captcha' => ['activo' => 'required|boolean', 'secreto' => $reglaSecreto,
                'sitio' => 'nullable|string|max:255|regex:/\A[A-Za-z0-9_-]+\z/', 'desde_fallos' => 'required|integer|between:0,20'],
            'inventario' => ['conteos' => 'required|boolean', ...$this->reglasRoles(CredencialesIntegraciones::ROLES_INVENTARIO)],
        };
        $entrada = $request->isJson() ? $request->json()->all() : $request->request->all();
        if ($servicio === 'gemini' && is_string($entrada['secreto'] ?? null)) {
            $entrada['secreto'] = $this->normalizarClaveGemini($entrada['secreto']);
        }
        $datos = validator($entrada, $reglas, [
            'secreto.regex' => self::ERROR_FORMATO_GEMINI,
            'secreto.not_regex' => 'Pega solo el secreto del servicio, sin espacios ni saltos de línea.',
        ], ['secreto' => $servicio === 'gemini' ? 'clave API de Gemini' : 'secreto del servicio'])->validate();
        $secreto = $datos['secreto'] ?? null;
        unset($datos['secreto']);
        $this->retirarSecreto($request);

        [$reemplazada, $teniaClave] = Cache::lock('configuracion-integraciones', 20)->block(5, fn () => DB::transaction(function () use (
            $request, $servicio, $credenciales, $auditoria, $estados, $secreto, $datos,
        ) {
            $actual = $credenciales->enAjustes($servicio);
            $campoPublico = ['google' => 'cliente', 'captcha' => 'sitio'][$servicio] ?? null;
            if (isset($datos['activo']) && $datos['activo']
                && (($secreto === null && !$actual['clave_configurada']) || ($campoPublico && blank($datos[$campoPublico] ?? null)))) {
                throw ValidationException::withMessages(['secreto' => 'Completa las credenciales del servicio antes de activarlo.']);
            }
            $opciones = $datos;
            if (array_key_exists('activo', $opciones)) {
                $opciones['activo'] = (bool) $opciones['activo'];
            }
            if ($servicio === 'inventario') {
                $opciones['roles'] = array_values($opciones['roles'] ?? []);
                $opciones['conteos'] = (bool) $opciones['conteos'];
            }
            if ($servicio === 'captcha') {
                $opciones['desde_fallos'] = (int) $opciones['desde_fallos'];
            }
            if ($servicio === 'gemini' && $actual['clave_configurada']) {
                $estados->consultar('gemini', $actual);
            }
            $reemplazada = $credenciales->guardar($servicio, $opciones, $secreto);
            $this->auditar($request, $auditoria, $servicio, 'actualizacion', [
                ...array_intersect_key($opciones, array_flip(['activo', 'roles', 'conteos'])),
                'clave_reemplazada' => $reemplazada,
            ]);

            return [$reemplazada, $actual['clave_configurada']];
        }));

        $mensaje = match (true) {
            $servicio === 'gemini' && $reemplazada => 'Clave de Gemini guardada. Puedes verificarla con Probar conexión.',
            $servicio === 'gemini' && $teniaClave => 'Ajustes de Gemini guardados. Se conservó la clave configurada.',
            default => 'Configuración de integración guardada.',
        };

        return to_route('admin.configuracion.credenciales.index')->with('status', $mensaje);
    }

    public function reemplazarClaveGemini(Request $request, CredencialesIntegraciones $credenciales, Auditoria $auditoria)
    {
        $entrada = ($request->isJson() ? $request->json()->all() : $request->request->all())['secreto'] ?? null;
        $clave = validator([
            'secreto' => is_string($entrada) ? $this->normalizarClaveGemini($entrada) : $entrada,
        ], ['secreto' => ['bail', 'required', 'string', 'max:2048', self::FORMATO_GEMINI]], [
            'secreto.regex' => self::ERROR_FORMATO_GEMINI,
        ], ['secreto' => 'clave API de Gemini'])->validate()['secreto'];
        $this->retirarSecreto($request);

        $reemplazada = Cache::lock('configuracion-integraciones', 20)->block(5, fn () => DB::transaction(function () use (
            $request, $credenciales, $auditoria, $clave,
        ) {
            $reemplazada = $credenciales->reemplazarSecreto('gemini', $clave);
            if ($reemplazada) {
                $this->auditar($request, $auditoria, 'gemini', 'actualizacion', ['clave_reemplazada' => true]);
            }

            return $reemplazada;
        }));
        $mensaje = $reemplazada
            ? 'Clave de Gemini reemplazada. Puedes verificarla con Probar conexión.'
            : 'Esa clave ya estaba guardada. Puedes seguir usándola.';

        return redirect(route('admin.configuracion.credenciales.index').'#gemini')->with('status', $mensaje);
    }

    private function retirarSecreto(Request $request): void
    {
        $request->request->remove('secreto');
        if ($request->isJson()) {
            $request->json()->remove('secreto');
        }
    }

    public function probarGemini(CredencialesIntegraciones $credenciales, Gemini $gemini, EstadoIntegraciones $estados)
    {
        try {
            $configuracion = $credenciales->valores('gemini');
            $resultado = filled($configuracion['secreto'])
                ? $gemini->probar($configuracion['secreto'], $configuracion['modelo'])
                : ['ok' => false, 'mensaje' => 'Guarda una clave de Gemini antes de probar la conexión.'];
        } catch (DecryptException) {
            $resultado = ['ok' => false, 'mensaje' => 'No se pudo leer la clave cifrada. Guárdala de nuevo y repite la prueba.'];
        }
        if ($credenciales->enAjustes('gemini')['clave_configurada']) {
            $estados->registrar('gemini', $resultado['ok'], $resultado['mensaje']);
        }

        return redirect(route('admin.configuracion.credenciales.index').'#gemini')->with('prueba_gemini', $resultado);
    }

    public function restablecer(Request $request, string $servicio, CredencialesIntegraciones $credenciales, Auditoria $auditoria)
    {
        $request->validate(['confirmar' => 'accepted']);
        Cache::lock('configuracion-integraciones', 20)->block(5, fn () => DB::transaction(function () use ($request, $servicio, $credenciales, $auditoria) {
            if ($credenciales->restablecer($servicio)) {
                $this->auditar($request, $auditoria, $servicio, 'actualizacion', ['restablecido' => true]);
            }
        }));

        return to_route('admin.configuracion.credenciales.index')->with('status', 'Se restauró la configuración inicial del servicio.');
    }

    private function reglasRoles(array $roles): array
    {
        return ['roles' => 'sometimes|array|max:'.count($roles), 'roles.*' => ['string', 'distinct', Rule::in($roles)]];
    }

    private function normalizarClaveGemini(string $clave): ?string
    {
        $bordes = '/\A[\s\p{Z}\x{200B}\x{FEFF}]+|[\s\p{Z}\x{200B}\x{FEFF}]+\z/u';
        $clave = preg_replace($bordes, '', $clave) ?? $clave;
        $clave = preg_replace('/\A(?:export\s+)?(?:GEMINI_API_KEY|GOOGLE_API_KEY)\s*=\s*/', '', $clave) ?? $clave;
        if (preg_match('/\A([\'"])(.*)\1\z/s', $clave, $partes)) {
            $clave = preg_replace($bordes, '', $partes[2]) ?? $partes[2];
        }

        return $clave === '' ? null : $clave;
    }

    private function auditar(Request $request, Auditoria $auditoria, string $servicio, string $tipo, array $datos): void
    {
        $auditoria->registrar([
            'tipo_evento' => $tipo, 'modulo_afectado' => 'credenciales_integraciones',
            'user_id' => $request->user()->id, 'almacen_id' => $request->user()->almacen_id,
            'valores_nuevos' => ['servicio' => $servicio, ...$datos],
        ]);
    }
}
