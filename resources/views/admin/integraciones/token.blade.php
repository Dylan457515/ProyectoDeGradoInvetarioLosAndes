<x-pantalla-sensible-layout titulo="Token creado">
    <section class="max-w-xl space-y-4 rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <h2 class="text-lg font-semibold">Token creado</h2>
        <p class="text-sm text-slate-600">Copia el token y guárdalo en el dispositivo que lo usará. Esta es la única vez que se muestra.</p>
        <label class="block text-sm font-semibold">Token de acceso
            <input readonly autocomplete="off" spellcheck="false" value="{{ $clave }}" class="mt-1 w-full rounded-md border-slate-300 font-mono text-sm">
        </label>
        <a href="{{ route('admin.integraciones.index') }}" class="ajustes-boton ajustes-boton--primario">Volver a Integraciones API</a>
    </section>
    <script type="module" nonce="{{ $nonce }}" src="{{ \Illuminate\Support\Facades\Vite::asset('resources/js/confirmacion-sensible.js') }}"></script>
</x-pantalla-sensible-layout>
