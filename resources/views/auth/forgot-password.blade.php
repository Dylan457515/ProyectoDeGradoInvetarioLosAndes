<x-pantalla-acceso titulo="Recuperar contraseña">
    <p class="mb-6 text-sm leading-relaxed text-slate-600">Escribe el correo registrado en Control. Si la cuenta está habilitada, recibirás un enlace para crear una contraseña nueva.</p>

    @session('status')
        <p class="mb-5 rounded-lg bg-blue-50 p-3 text-sm text-blue-900" role="status">{{ $value }}</p>
    @endsession

    <x-validation-errors class="mb-4" />

    <form method="post" action="{{ route('password.email') }}" class="space-y-5">
        @csrf
        <div>
            <x-label for="email" value="Correo electrónico" />
            <x-input id="email" class="mt-1 block h-11 w-full" type="email" name="email" :value="old('email')"
                required autofocus autocomplete="email" />
        </div>
        <button type="submit" class="w-full rounded-lg bg-slate-900 px-4 py-3 font-semibold text-white hover:bg-slate-700">
            Enviar enlace de recuperación
        </button>
    </form>
    <a href="{{ route('login') }}" class="mt-5 inline-block text-sm font-semibold text-blue-800 hover:underline">Volver a iniciar sesión</a>
</x-pantalla-acceso>
