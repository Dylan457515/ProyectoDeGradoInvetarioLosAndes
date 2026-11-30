<x-pantalla-sensible-layout titulo="Claves API y permisos" ajustes>
        @include('admin.operaciones.avisos')
        <div class="grid gap-4 lg:grid-cols-2">
            @foreach ([
                'gemini' => 'API de Gemini',
                'google' => 'Inicio de sesión · Google',
                'captcha' => 'Verificación de acceso · Turnstile',
                'inventario' => 'API de inventario · Tokens',
            ] as $id => $titulo)
                @php
                    $servicio = $servicios[$id];
                    $tieneClave = $id !== 'inventario';
                    $editado = old('formulario') === $id;
                    $campo = fn ($nombre, $inicial) => $editado ? old($nombre, $inicial) : $inicial;
                    [$etiqueta, $color] = match ($servicio['estado']) {
                        'conectado' => ['Conectado', 'bg-emerald-50 text-emerald-900 ring-emerald-200'],
                        'error' => ['Error de conexión', 'bg-red-50 text-red-900 ring-red-200'],
                        'pendiente' => ['Por verificar', 'bg-amber-50 text-amber-900 ring-amber-200'],
                        'desactivado' => ['Desactivado', 'bg-slate-100 text-slate-700 ring-slate-200'],
                        'incompleto' => ['Sin configurar', 'bg-slate-100 text-slate-700 ring-slate-200'],
                    };
                @endphp
                <section id="{{ $id }}" class="rounded-xl border border-slate-200 bg-white p-5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="text-lg font-semibold">{{ $titulo }}</h2>
                        <span class="rounded-full px-3 py-1 text-xs font-semibold ring-1 ring-inset {{ $color }}">{{ $etiqueta }}</span>
                    </div>
                    @if ($tieneClave)
                        <p class="mt-1 text-sm text-slate-600">
                            @if ($servicio['clave_configurada'])
                                Clave configurada · {{ $servicio['clave_guardada_en_panel'] ? 'Guardada en Ajustes' : 'Configurada en el servidor' }}
                            @else
                                Clave pendiente
                            @endif
                        </p>
                    @else
                        <p class="mt-1 text-sm text-slate-600">La política se aplica también a los tokens ya emitidos.</p>
                    @endif
                    @if ($servicio['ultimo'])
                        @php($comprobado = \Carbon\CarbonImmutable::parse($servicio['ultimo']->comprobado_at))
                        <p class="mt-2 text-sm text-slate-700">
                            Última comprobación <time datetime="{{ $comprobado->toIso8601String() }}">{{ $comprobado->format('d/m/Y H:i') }}</time>.
                            {{ $servicio['ultimo']->detalle }}
                        </p>
                    @elseif ($servicio['estado'] === 'pendiente')
                        <p class="mt-2 text-sm text-slate-700">
                            {{ match ($id) {
                                'gemini' => 'Usa Probar conexión para verificar la clave y el modelo.',
                                'google' => 'Completa un inicio de sesión con Google para verificar la conexión.',
                                'captcha' => 'El estado se comprueba al completar un desafío de Turnstile en el inicio de sesión.',
                                'inventario' => 'El estado se comprueba cuando una solicitud con token autorizado termina correctamente.',
                            } }}
                        </p>
                    @endif

                    <form data-confirmacion-sensible method="post" action="{{ route('admin.configuracion.credenciales.update', $id) }}" class="mt-4 space-y-4">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="formulario" value="{{ $id }}">
                        @if ($tieneClave)
                            <label class="block text-sm font-semibold">Estado
                                <select name="activo" class="mt-1 block w-full rounded-lg border-slate-300">
                                    <option value="0" @selected(!$campo('activo', $servicio['activo']))>Desactivado</option>
                                    <option value="1" @selected($campo('activo', $servicio['activo']))>Activo</option>
                                </select>
                            </label>
                            @if ($id !== 'gemini' || !$servicio['clave_configurada'])
                                <label class="block text-sm font-semibold">{{ $id === 'gemini' ? 'Clave API de Gemini' : 'Nuevo secreto' }}
                                    <input name="secreto" type="password" autocomplete="new-password" maxlength="2048"
                                        class="mt-1 block w-full rounded-lg border-slate-300"
                                        @if ($id === 'gemini') aria-describedby="clave-gemini-ayuda" spellcheck="false" @endif
                                        placeholder="{{ $servicio['clave_configurada'] ? 'Deja vacío para conservar la clave' : 'Ingresa la nueva clave' }}">
                                </label>
                                @if ($id === 'gemini')
                                    <p id="clave-gemini-ayuda" class="text-sm text-slate-600">Copia la clave API de Google AI Studio y pégala aquí en una sola línea.</p>
                                @endif
                            @else
                                <p class="text-sm text-slate-600">La clave configurada se conserva al cambiar el modelo o el estado.</p>
                            @endif
                        @endif

                        @if ($id === 'gemini')
                            <label class="block text-sm font-semibold">Modelo
                                <input name="modelo" value="{{ $campo('modelo', $servicio['modelo']) }}" required maxlength="87"
                                    class="mt-1 block w-full rounded-lg border-slate-300">
                            </label>
                        @elseif ($id === 'google')
                            <label class="block text-sm font-semibold">ID del cliente de Google
                                <input name="cliente" value="{{ $campo('cliente', $servicio['cliente']) }}" maxlength="255"
                                    class="mt-1 block w-full rounded-lg border-slate-300">
                            </label>
                            <p class="break-all text-sm text-slate-600">URI de redirección para registrar en Google <code>{{ $callbackGoogle }}</code></p>
                        @elseif ($id === 'captcha')
                            <label class="block text-sm font-semibold">Clave pública del sitio
                                <input name="sitio" value="{{ $campo('sitio', $servicio['sitio']) }}" maxlength="255"
                                    class="mt-1 block w-full rounded-lg border-slate-300">
                            </label>
                            <label class="block text-sm font-semibold">Solicitar verificación a partir de cuántos intentos fallidos
                                <input name="desde_fallos" type="number" min="0" max="20" required
                                    value="{{ $campo('desde_fallos', $servicio['desde_fallos']) }}" class="mt-1 block w-full rounded-lg border-slate-300">
                            </label>
                        @else
                            <label class="flex items-center gap-2 text-sm font-semibold">
                                <input type="hidden" name="conteos" value="0">
                                <input type="checkbox" name="conteos" value="1" @checked($campo('conteos', $servicio['conteos']))>
                                Permitir registrar conteos si el token tiene ese permiso
                            </label>
                        @endif

                        @if ($id === 'inventario')
                            <fieldset class="space-y-2">
                                <legend class="text-sm font-semibold">Roles con acceso</legend>
                                <div class="grid gap-2 sm:grid-cols-2">
                                    @foreach ($rolesInventario as $rol)
                                        <label class="flex items-center gap-2 text-sm">
                                            <input type="checkbox" name="roles[]" value="{{ $rol }}"
                                                @checked(in_array($rol, (array) ($editado ? old('roles', []) : $servicio['roles']), true))>
                                            {{ $roles[$rol] }}
                                        </label>
                                    @endforeach
                                </div>
                            </fieldset>
                        @endif

                        <button class="ajustes-boton ajustes-boton--primario">Guardar configuración</button>
                    </form>

                    @if ($id === 'gemini')
                        @if ($servicio['clave_configurada'])
                            <details class="mt-4 border-t border-slate-200 pt-3" @if(old('formulario') === 'gemini-clave') open @endif>
                                <summary class="cursor-pointer text-sm font-semibold text-slate-700">Reemplazar clave API</summary>
                                <form data-confirmacion-sensible method="post" action="{{ route('admin.configuracion.credenciales.gemini.clave') }}" class="mt-2 space-y-2">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="formulario" value="gemini-clave">
                                    <label class="block text-sm font-semibold">Nueva clave API de Gemini
                                        <input name="secreto" type="password" autocomplete="new-password" maxlength="2048" spellcheck="false"
                                            class="mt-1 block w-full rounded-lg border-slate-300" required>
                                    </label>
                                    <button class="ajustes-boton">Guardar nueva clave</button>
                                </form>
                            </details>
                        @endif
                        <form data-confirmacion-sensible method="post" action="{{ route('admin.configuracion.credenciales.gemini.probar') }}"
                            class="mt-4 space-y-2 border-t border-slate-200 pt-3">
                            @csrf
                            <button class="ajustes-boton disabled:cursor-not-allowed disabled:opacity-50" @disabled(!$servicio['clave_configurada'])>
                                Probar conexión
                            </button>
                            <p class="text-sm text-slate-600">La prueba usa la clave y el modelo guardados. Guarda primero cualquier cambio.</p>
                        </form>
                        @session('prueba_gemini')
                            <p role="status" @class([
                                'mt-3 rounded-lg border p-3 text-sm',
                                'border-emerald-200 bg-emerald-50 text-emerald-900' => $value['ok'],
                                'border-amber-200 bg-amber-50 text-amber-900' => !$value['ok'],
                            ])>{{ $value['mensaje'] }}</p>
                        @endsession
                    @endif

                    @if ($id === 'inventario' && auth()->user()->can('usar-api-inventario') && app(\App\Services\Modulos::class)->habilitado('integraciones'))
                        <a class="mt-4 inline-block text-sm font-semibold text-blue-800 underline" href="{{ route('admin.integraciones.index') }}">Crear o revocar mis tokens</a>
                    @endif
                    @if ($servicio['guardado_en_panel'])
                        <details class="mt-4 border-t border-slate-200 pt-3">
                            <summary class="cursor-pointer text-sm font-semibold text-slate-700">Restablecer este servicio</summary>
                            <form data-confirmacion-sensible method="post" action="{{ route('admin.configuracion.credenciales.restablecer', $id) }}" class="mt-2 space-y-2">
                                @csrf
                                @method('DELETE')
                                    @if ($id === 'gemini')
                                        <p class="text-sm text-slate-600">Esto quitará la clave guardada en Ajustes y retomará la configuración inicial del servidor.</p>
                                    @endif
                                <label class="flex items-center gap-2 text-sm">
                                    <input name="confirmar" type="checkbox" value="1" required> Volver a la configuración inicial del servidor
                                </label>
                                <button class="ajustes-boton ajustes-boton--riesgo">Restablecer servicio</button>
                            </form>
                        </details>
                    @endif
                </section>
            @endforeach
        </div>
    <x-confirmacion-contrasena id="confirmar-accion-credenciales" :nonce="$nonce"
        :accion="route('password.confirm.store', absolute: false)"
        descripcion="Confirma tu contraseña para continuar con el cambio en las integraciones." integrada />
</x-pantalla-sensible-layout>
