<x-pantalla-acceso titulo="Verificación en dos pasos">
    <div x-data="{ recovery: @js($errors->has('recovery_code')) }">
        <p class="mb-6 text-sm leading-relaxed text-slate-600" x-show="!recovery">
            Ingresa el código de tu aplicación autenticadora para confirmar el acceso.
        </p>
        <p class="mb-6 text-sm leading-relaxed text-slate-600" x-cloak x-show="recovery">
            Ingresa uno de tus códigos de recuperación.
        </p>

        <x-validation-errors class="mb-4" />

        <form method="post" action="{{ route('two-factor.login.store') }}" class="space-y-5">
            @csrf

            <div x-show="!recovery">
                <x-label for="code" value="Código de verificación" />
                <x-input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code"
                    class="mt-1 block h-11 w-full" x-ref="code" x-bind:disabled="recovery" x-bind:required="!recovery"
                    :autofocus="!$errors->has('recovery_code')" />
            </div>

            <div x-cloak x-show="recovery">
                <x-label for="recovery_code" value="Código de recuperación" />
                <x-input id="recovery_code" name="recovery_code" type="text" autocomplete="one-time-code"
                    class="mt-1 block h-11 w-full" x-ref="recoveryCode" x-bind:disabled="!recovery" x-bind:required="recovery"
                    x-init="if (recovery) $nextTick(() => $el.focus())" />
            </div>

            <button type="submit" class="w-full rounded-lg bg-slate-900 px-4 py-3 font-semibold text-white hover:bg-slate-700">
                Entrar
            </button>

            <div class="flex flex-wrap items-center justify-between gap-3 text-sm">
                <button type="button" class="font-medium text-blue-800 hover:underline" x-show="!recovery"
                    x-on:click="recovery = true; $nextTick(() => $refs.recoveryCode.focus())">
                    Usar un código de recuperación
                </button>
                <button type="button" class="font-medium text-blue-800 hover:underline" x-cloak x-show="recovery"
                    x-on:click="recovery = false; $nextTick(() => $refs.code.focus())">
                    Usar el código de la app
                </button>
                <a href="{{ route('login') }}" class="font-medium text-slate-700 hover:underline">Volver a iniciar sesión</a>
            </div>
        </form>
    </div>
</x-pantalla-acceso>
