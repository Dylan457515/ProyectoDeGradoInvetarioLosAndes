<x-pantalla-sensible-layout titulo="Correo saliente" ajustes>
    <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6" aria-labelledby="titulo-correo">
        <div class="mb-5 flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 id="titulo-correo" class="text-lg font-semibold">Remitente de recuperación</h2>
                <p class="mt-1 text-sm text-slate-600">Los enlaces se envían al correo registrado en la cuenta de cada usuario.</p>
            </div>
            @php
                $estadoTexto = match ($estado['estado']) {
                    'conectado' => 'Gmail aceptó la última prueba',
                    'error' => 'Última prueba fallida',
                    'desactivado' => 'Envío pausado',
                    'pendiente' => 'Pendiente de prueba',
                    default => 'Sin configurar',
                };
            @endphp
            <div class="flex flex-wrap items-center gap-2">
                <span class="rounded-full bg-blue-50 px-3 py-1 text-sm font-semibold text-blue-900">{{ $estadoTexto }}</span>
                <a href="#prueba-correo" class="ajustes-boton">Ir a la prueba de correo</a>
            </div>
        </div>

        @include('admin.operaciones.avisos')
        <form data-confirmacion-sensible action="{{ route('admin.configuracion.correo.guardar') }}" method="post" class="grid gap-4 sm:grid-cols-2">
            @csrf
            @method('PUT')
            <label class="block text-sm font-semibold">Cuenta remitente de Gmail
                <input name="remitente" type="email" maxlength="254" value="{{ old('remitente', $ajustes['remitente']) }}" required
                    class="mt-1 block w-full rounded-lg border-slate-300 text-sm">
            </label>
            <label class="block text-sm font-semibold">Nombre del remitente
                <input name="nombre" maxlength="100" value="{{ old('nombre', $ajustes['nombre']) }}" placeholder="Nombre de la empresa"
                    class="mt-1 block w-full rounded-lg border-slate-300 text-sm">
            </label>
            <div class="text-sm sm:col-span-2">
                @if ($ajustes['clave_configurada'])
                    <p class="mb-2 font-medium text-slate-700">Clave configurada. Si cambias de cuenta, ingresa la clave de la nueva cuenta.</p>
                    <details class="max-w-md" @if ($errors->has('secreto')) open @endif>
                        <summary class="mb-2 cursor-pointer font-semibold">Cambiar contraseña de aplicación</summary>
                @endif
                <div class="max-w-md">
                    <label for="clave-correo" @class(['font-semibold', 'sr-only' => $ajustes['clave_configurada']])>Clave de envío generada por Google</label>
                    <x-campo-clave id="clave-correo" name="secreto" maxlength="40" autocomplete="new-password"
                        :required="!$ajustes['clave_configurada']" aria-describedby="ayuda-clave-correo" />
                    <p id="ayuda-clave-correo" class="mt-2 text-slate-600">Es una clave de 16 letras que Google genera aparte de la contraseña de inicio de sesión. Activa la verificación en dos pasos en la cuenta remitente y crea una clave llamada «Control».</p>
                    <a href="https://myaccount.google.com/apppasswords" target="_blank" rel="noopener noreferrer"
                        class="mt-2 inline-block font-semibold text-blue-800 underline">Crear contraseña de aplicación en Google</a>
                </div>
                @if ($ajustes['clave_configurada'])
                    </details>
                @endif
            </div>
            <label class="flex items-center gap-2 text-sm font-medium sm:col-span-2">
                <input type="hidden" name="activo" value="0">
                <input type="checkbox" name="activo" value="1" @checked(old('activo', $ajustes['activo'])) class="rounded border-slate-300">
                Habilitar envío de enlaces de recuperación
            </label>
            <div class="sm:col-span-2">
                <button type="submit" class="ajustes-boton ajustes-boton--primario">Guardar configuración</button>
            </div>
        </form>
    </section>

    <section id="prueba-correo" class="mt-5 scroll-mt-24 rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6" aria-labelledby="titulo-prueba">
        <h2 id="titulo-prueba" class="text-lg font-semibold">Probar el correo saliente</h2>
        <p class="mt-1 text-sm text-slate-600">La prueba usa la configuración guardada. Comprueba que el mensaje llegue a la bandeja de entrada o a spam.</p>
        @session('correo_prueba')
            <div id="resultado-correo-prueba" role="{{ $value['aceptado'] ? 'status' : 'alert' }}"
                @class(['mt-3 rounded-lg p-3 text-sm', 'bg-emerald-50 text-emerald-900' => $value['aceptado'], 'bg-red-50 text-red-900' => !$value['aceptado']])>
                <p class="font-semibold">Destino de la prueba: {{ $value['destino'] }}</p>
                <p class="mt-1">{{ $value['mensaje'] }}</p>
            </div>
        @else
            @if ($estado['ultimo'])
                <p class="mt-3 text-sm text-slate-700">{{ $estado['ultimo']->detalle }}</p>
            @endif
        @endsession
        <form data-confirmacion-sensible action="{{ route('admin.configuracion.correo.probar') }}" method="post" class="mt-4 flex flex-wrap items-end gap-3">
            @csrf
            <label class="block min-w-0 flex-1 text-sm font-semibold sm:max-w-sm">Correo de destino
                <input name="destino" type="email" maxlength="254" value="{{ old('destino', '') }}" required autocomplete="off"
                    class="mt-1 block w-full rounded-lg border-slate-300 text-sm">
            </label>
            <button type="submit" class="ajustes-boton ajustes-boton--primario" @disabled(!$ajustes['clave_configurada'])
                >Enviar correo de prueba</button>
        </form>
        @unless ($ajustes['clave_configurada'])
            <p class="mt-2 text-sm text-slate-600">Guarda el remitente y su clave para habilitar el botón.</p>
        @endunless
    </section>

    <x-confirmacion-contrasena id="confirmar-correo" :nonce="$nonce" :accion="route('password.confirm.store', absolute: false)"
        descripcion="Confirma tu contraseña para cambiar el correo saliente o enviar una prueba." integrada />
</x-pantalla-sensible-layout>
