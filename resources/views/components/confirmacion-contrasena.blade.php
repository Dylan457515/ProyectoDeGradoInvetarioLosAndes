@props(['id', 'nonce' => null, 'accion', 'descripcion', 'cancelar' => null, 'cancelarPost' => false, 'cerrarSesion' => false, 'integrada' => false])

<dialog id="{{ $id }}" class="confirmacion-contrasena" data-confirmacion-dialogo
    @if ($integrada) data-estado="{{ route('password.confirm.estado', absolute: false) }}" @else open @endif
    aria-labelledby="confirmacion-contrasena-titulo" aria-describedby="confirmacion-contrasena-descripcion">
    <div class="border-b border-slate-200 bg-slate-50 p-5 sm:p-6">
        <x-marca-confirmacion class="mb-4" />
        <h2 id="confirmacion-contrasena-titulo" class="text-xl font-semibold tracking-tight">Confirma tu contraseña</h2>
        <p id="confirmacion-contrasena-descripcion" class="mt-2 text-sm leading-relaxed text-slate-600">
            {{ $descripcion }}
        </p>
    </div>

    <form method="post" action="{{ $accion }}" class="p-5 sm:p-6" data-confirmacion-formulario>
        @csrf
        <label for="confirmacion-contrasena-password" class="block text-sm font-semibold">Contraseña</label>
        <div class="mt-2 flex gap-2">
            <input id="confirmacion-contrasena-password" name="password" type="password" required autofocus autocomplete="current-password"
                class="min-w-0 flex-1 rounded-lg border-slate-300 focus:border-blue-600 focus:ring-blue-600"
                @error('password') aria-invalid="true" aria-describedby="confirmacion-contrasena-error" @enderror>
            <button id="confirmacion-contrasena-mostrar" type="button" aria-controls="confirmacion-contrasena-password"
                class="ajustes-boton confirmacion-contrasena-visibilidad" hidden>Mostrar</button>
        </div>
        @error('password')
            <p id="confirmacion-contrasena-error" role="alert" class="mt-2 text-sm text-red-700">{{ $message }}</p>
        @else
            <p id="confirmacion-contrasena-error" role="alert" class="mt-2 text-sm text-red-700" hidden></p>
        @enderror
        <div class="mt-6 flex flex-wrap justify-end gap-2">
            @if ($integrada)
                <button id="confirmacion-contrasena-cancelar" type="button" class="ajustes-boton">Cancelar</button>
            @elseif ($cancelarPost)
                <button id="confirmacion-contrasena-cancelar" type="submit" form="confirmacion-cancelar-form" class="ajustes-boton">Cancelar</button>
            @elseif ($cancelar)
                <a id="confirmacion-contrasena-cancelar" class="ajustes-boton" href="{{ $cancelar }}">Cancelar</a>
            @endif
            <button type="submit" class="ajustes-boton ajustes-boton--primario">Confirmar y continuar</button>
        </div>
    </form>
    @if ($cancelarPost)
        <form id="confirmacion-cancelar-form" action="{{ $cancelar }}" method="post">@csrf</form>
    @endif
    @if ($cerrarSesion)
        <form method="post" action="{{ route('logout') }}" class="border-t border-slate-200 px-5 py-3 text-right sm:px-6">
            @csrf
            <button type="submit" class="text-sm font-medium text-slate-700 underline">Cerrar sesión</button>
        </form>
    @endif
</dialog>

@if ($nonce)
    <script type="module" nonce="{{ $nonce }}" src="{{ \Illuminate\Support\Facades\Vite::asset('resources/js/confirmacion-sensible.js') }}"></script>
@endif
