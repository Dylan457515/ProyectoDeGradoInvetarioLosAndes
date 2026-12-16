@php
    $titulo = $usuario->exists ? 'Editar usuario' : 'Nuevo usuario';
    $migracionRestringida = !\App\Services\AccesoUsuarios::correoAdmitido(auth()->user()->email)
        && !request()->attributes->get('control.acceso_local_demostracion');
@endphp
<x-admin-layout :tittle="$titulo" :breadcrumbs="[['name' => 'Usuarios', 'href' => route('admin.usuarios.index')], ['name' => $titulo]]">
    <x-slot name="action">
        <div class="flex flex-wrap items-center gap-3">
            @unless ($migracionRestringida)
                <a class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-semibold text-slate-800 hover:bg-slate-100"
                    href="{{ route('admin.dashboard') }}">Volver al inicio</a>
            @endunless
            <form method="post" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-semibold text-slate-800 hover:bg-slate-100">Cerrar sesión</button>
            </form>
        </div>
    </x-slot>
    <form data-confirmacion-sensible method="post" action="{{ $usuario->exists ? route('admin.usuarios.update', $usuario) : route('admin.usuarios.store') }}"
          class="max-w-3xl space-y-5 rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
        @csrf
        @if($usuario->exists) @method('PUT') @endif
        <x-validation-errors />
        @if (config('control.dominio_acceso') && auth()->user()->is($usuario) && !\App\Services\AccesoUsuarios::correoAdmitido($usuario->email))
            <p class="rounded-lg bg-amber-50 p-3 text-sm text-amber-900">Actualiza el correo de tu cuenta a tu Gmail real para habilitar el acceso habitual.</p>
        @endif
        <div class="grid gap-4 sm:grid-cols-2">
            <label class="text-sm font-medium">Nombre completo
                <input name="name" value="{{ old('name', $usuario->name) }}" required maxlength="120" pattern="{{ \App\Rules\NombrePersona::PATRON }}" title="{{ \App\Rules\NombrePersona::MENSAJE }}" class="mt-1 block w-full rounded-lg border-slate-300">
            </label>
            <label class="text-sm font-medium">Correo electrónico
                <input name="email" type="email" value="{{ old('email', $usuario->email) }}" required maxlength="255" class="mt-1 block w-full rounded-lg border-slate-300">
                @if (config('control.dominio_acceso')) <span class="mt-1 block text-xs text-slate-600">Usa una dirección {{ '@'.config('control.dominio_acceso') }}.</span> @endif
            </label>
            <x-telefono-contacto label="Teléfono (opcional)" :value="old('telefono', $usuario->telefono)" />
            <label class="text-sm font-medium">Rol
                <select name="rol" class="mt-1 block w-full rounded-lg border-slate-300">
                    @foreach ($roles as $id => $rol)
                        <option value="{{ $id }}" @selected(old('rol', $usuario->rol) === $id)>{{ $rol }}</option>
                    @endforeach
                </select>
            </label>
            <label class="text-sm font-medium">Almacén asignado
                <select name="almacen_id" class="mt-1 block w-full rounded-lg border-slate-300">
                    <option value="">Todos los almacenes</option>
                    @foreach ($almacenes as $almacen)
                        <option value="{{ $almacen->id }}" @selected(old('almacen_id', $usuario->almacen_id) == $almacen->id)>{{ $almacen->nombre }}</option>
                    @endforeach
                </select>
            </label>
            <div class="text-sm font-medium">
                <label for="clave-usuario">{{ $usuario->exists ? 'Nueva contraseña (opcional)' : 'Contraseña' }}</label>
                <x-campo-clave id="clave-usuario" name="password" autocomplete="new-password" minlength="10" maxlength="72"
                    :required="!$usuario->exists" aria-describedby="ayuda-clave-usuario" />
                <p id="ayuda-clave-usuario" class="mt-2 text-slate-600">{{ $usuario->exists ? 'Déjala vacía para conservar la contraseña actual. La nueva requiere al menos 10 caracteres.' : 'Usa al menos 10 caracteres.' }}</p>
            </div>
            <div class="text-sm font-medium">
                <label for="confirma-clave-usuario">Confirmar contraseña</label>
                <x-campo-clave id="confirma-clave-usuario" name="password_confirmation" autocomplete="new-password" :required="!$usuario->exists" />
            </div>
        </div>
        <input type="hidden" name="activo" value="0">
        <label class="flex items-center gap-2"><input type="checkbox" name="activo" value="1" @checked(old('activo', $usuario->activo)) class="rounded"> Cuenta activa</label>
        <div class="flex items-center justify-end gap-4 border-t pt-4">
            @unless ($migracionRestringida)
                <a class="text-sm text-slate-700 hover:underline" href="{{ route('admin.usuarios.index') }}">Cancelar</a>
            @endunless
            <button class="rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white">Guardar usuario</button>
        </div>
    </form>
</x-admin-layout>
