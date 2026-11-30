@props(['id', 'titulo', 'borrador'])

<section id="{{ $id }}-panel" class="rounded-xl border border-blue-200 bg-white p-4">
    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
        <label for="{{ $id }}" class="font-semibold text-slate-900">{{ $titulo }}</label>
        <button type="button" class="ajustes-boton" id="{{ $id }}-copiar">Copiar texto</button>
    </div>
    <p class="mb-2 text-sm text-slate-600">
        {{ $borrador['gemini'] ? 'Redacción asistida por Gemini.' : 'Redacción con la plantilla del sistema.' }}
        Revisa el texto y ajusta lo que necesites.
    </p>
    <textarea id="{{ $id }}" rows="11" class="block w-full rounded-lg border-slate-300 bg-slate-50 text-sm text-slate-900">{{ $borrador['texto'] }}</textarea>
    <p id="{{ $id }}-estado" class="mt-2 text-sm text-slate-700" role="status"></p>
</section>

@push('js')
    <script>
        (() => {
            const id = {{ Illuminate\Support\Js::from($id) }};
            const texto = document.getElementById(id);
            const estado = document.getElementById(id + '-estado');
            document.getElementById(id + '-copiar').addEventListener('click', async () => {
                try {
                    await navigator.clipboard.writeText(texto.value);
                    estado.textContent = 'Texto copiado.';
                } catch {
                    texto.focus();
                    texto.select();
                    estado.textContent = 'Texto seleccionado. Usa la opción de copiar de tu dispositivo.';
                }
            });
        })();
    </script>
@endpush
