<x-pantalla-acceso titulo="Crear nueva contraseña">
    <p class="mb-6 text-sm leading-relaxed text-slate-600">Elige la nueva contraseña que usarás para entrar a Control.</p>
    <x-validation-errors class="mb-4" />

    <form method="post" action="{{ route('password.update') }}" class="space-y-5">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <div>
            <x-label for="email" value="Correo electrónico" />
            <x-input id="email" class="mt-1 block h-11 w-full" type="email" name="email" :value="old('email', $request->email)"
                required autocomplete="username" />
        </div>
        <div>
            <x-label for="password" value="Nueva contraseña" />
            <x-campo-clave id="password" class="h-11" name="password" required autofocus autocomplete="new-password"
                minlength="8" aria-describedby="ayuda-nueva-clave" />
            <p id="ayuda-nueva-clave" class="mt-2 text-sm text-slate-600">Usa al menos 8 caracteres.</p>
        </div>
        <div>
            <x-label for="password_confirmation" value="Repite la nueva contraseña" />
            <x-campo-clave id="password_confirmation" class="h-11" name="password_confirmation"
                required autocomplete="new-password" />
        </div>
        <button type="submit" class="w-full rounded-lg bg-slate-900 px-4 py-3 font-semibold text-white hover:bg-slate-700">
            Guardar nueva contraseña
        </button>
    </form>
    <div class="mt-5 flex flex-wrap gap-x-5 gap-y-2 text-sm font-semibold text-blue-800">
        <a href="{{ route('login') }}" class="hover:underline">Volver a iniciar sesión</a>
        <a href="{{ route('password.request') }}" class="hover:underline">Solicitar otro enlace</a>
    </div>
</x-pantalla-acceso>
