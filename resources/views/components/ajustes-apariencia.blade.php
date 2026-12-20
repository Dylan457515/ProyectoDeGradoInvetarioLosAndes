@props(['ajustes'])

@php
    use App\Services\AparienciaPanel;

    $actual = old('tema_panel', $ajustes['tema_panel']);
@endphp

<section id="apariencia" data-ajustes-panel="apariencia" class="scroll-mt-24 rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6">
    <h2 class="mb-1 text-lg font-semibold">Apariencia del panel</h2>
    <p class="mb-5 text-sm text-slate-600">Elige los colores de la barra superior y el menú lateral. El tema aplica sus colores a los botones automáticamente.</p>

    <form method="post" action="{{ route('admin.configuracion.apariencia') }}" data-ajustes-apariencia class="space-y-5">
        @csrf
        @method('PUT')
        <fieldset class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
            <legend class="sr-only">Tema del panel</legend>
            @foreach (AparienciaPanel::TEMAS as $clave => [$etiqueta, $superior, $lateral, $activo, $botones])
                <label class="flex cursor-pointer items-center gap-3 rounded-lg border border-slate-200 p-3 text-sm has-[:checked]:border-blue-700 has-[:checked]:ring-1 has-[:checked]:ring-blue-700">
                    <input type="radio" name="tema_panel" value="{{ $clave }}" @checked($actual === $clave) required>
                    <span class="grid h-9 w-14 shrink-0 grid-cols-2 grid-rows-3 overflow-hidden rounded border border-slate-300 bg-white" aria-hidden="true">
                        <span class="col-span-2" style="background-color:{{ $superior[0] }}"></span>
                        <span class="row-span-2" style="background-color:{{ $lateral[0] }}"></span>
                        <span class="row-span-2 m-auto h-2 w-3 rounded-sm" style="background-color:{{ $botones[0] }}"></span>
                    </span>
                    <span class="font-medium">{{ $etiqueta }}</span>
                </label>
            @endforeach
            <label class="flex cursor-pointer items-center gap-3 rounded-lg border border-slate-200 p-3 text-sm has-[:checked]:border-blue-700 has-[:checked]:ring-1 has-[:checked]:ring-blue-700">
                <input type="radio" name="tema_panel" value="{{ AparienciaPanel::PERSONALIZADO }}" @checked($actual === AparienciaPanel::PERSONALIZADO) required>
                <span class="font-medium">Personalizado</span>
            </label>
        </fieldset>
        <x-input-error for="tema_panel" />

        <fieldset data-colores-panel class="rounded-lg border border-slate-200 p-4">
            <legend class="px-1 text-sm font-medium">Colores del tema personalizado</legend>
            <div class="grid gap-3 sm:grid-cols-2">
                @foreach (['panel_superior' => 'Barra superior', 'panel_lateral' => 'Menú lateral'] as $campo => $etiqueta)
                    <label class="flex flex-wrap items-center gap-3 text-sm">
                        <input type="color" name="{{ $campo }}" value="{{ old($campo, $ajustes[$campo]) }}"
                            class="h-10 w-16 cursor-pointer rounded border border-slate-300 p-1">
                        {{ $etiqueta }}
                    </label>
                    <x-input-error :for="$campo" />
                @endforeach
            </div>
        </fieldset>

        <div class="flex justify-end">
            <button type="submit" class="ajustes-boton ajustes-boton--primario">Guardar apariencia</button>
        </div>
    </form>
</section>

@push('js')
    <script>
        (() => {
            const formulario = document.querySelector('[data-ajustes-apariencia]');
            const colores = formulario.querySelector('[data-colores-panel]');
            const actualizar = () => {
                colores.hidden = formulario.elements.tema_panel.value !== 'personalizado';
            };
            formulario.addEventListener('change', actualizar);
            actualizar();
        })();
    </script>
@endpush
