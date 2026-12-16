<x-pantalla-acceso titulo="Iniciar sesión">
    <x-validation-errors class="mb-4" />
    @session('status')<p class="mb-5 rounded-lg bg-emerald-50 p-3 text-sm text-emerald-900" role="status">{{ $value }}</p>@endsession
    @session('aviso_sesion')<p class="mb-5 rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-950" role="status">{{ $value }}</p>@endsession
    <form method="post" action="{{ route('login') }}" class="space-y-5">
        @csrf
        @php
            $captcha = app(\App\Services\CredencialesIntegraciones::class)->enAjustes('captcha');
            $intentos = app(\App\Services\IntentosIngreso::class);
            $correoAnterior = request()->duplicate(query: ['email' => old('email')]);
            $mostrarCaptcha = $captcha['activo'] && $captcha['sitio'] && $captcha['clave_configurada']
                && $intentos->fallos($correoAnterior) >= max(0, (int) $captcha['desde_fallos']);
        @endphp
        <div>
            <x-label for="email" value="Correo electrónico" />
            <x-input id="email" class="mt-1 block h-11 w-full" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" />
            @if (config('control.dominio_acceso'))
                <p class="mt-1 text-xs text-slate-600">Usa tu correo {{ '@'.config('control.dominio_acceso') }} y la contraseña de Control.</p>
            @endif
        </div>
        <div>
            <x-label for="password" value="Contraseña" />
            <x-campo-clave id="password" class="h-11" name="password" required autocomplete="current-password" />
        </div>
        <div class="flex flex-wrap items-center justify-between gap-3 text-sm">
            <label class="flex items-center gap-2 text-slate-700"><x-checkbox name="remember" /> Mantener sesión activa</label>
            @if (Route::has('password.request'))
                <a class="font-medium text-blue-800 hover:underline" href="{{ route('password.request') }}">¿Olvidaste tu contraseña?</a>
            @endif
        </div>
        @if ($mostrarCaptcha)
            <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
            <div class="cf-turnstile" data-sitekey="{{ $captcha['sitio'] }}" data-action="control_login" data-size="flexible"></div>
            <noscript><p class="text-sm text-red-800">Activa JavaScript para completar la verificación de seguridad.</p></noscript>
        @endif
        <button type="submit" class="w-full rounded-lg bg-slate-900 px-4 py-3 font-semibold text-white hover:bg-slate-700">Entrar</button>
    </form>
    @if (\App\Http\Controllers\GoogleAccesoController::disponible())
        <a href="{{ route('google.iniciar') }}" class="mt-4 block w-full rounded-lg border border-slate-300 px-4 py-3 text-center font-semibold text-slate-900 hover:bg-slate-50">Continuar con Google</a>
    @endif
</x-pantalla-acceso>
