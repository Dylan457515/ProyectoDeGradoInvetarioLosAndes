<div data-editor class="space-y-3">
    <div data-lineas class="space-y-3">
        @foreach (array_values(old('lineas', [$sugerencia ?? []])) as $indice => $linea)
            @include('admin.operaciones.linea')
        @endforeach
    </div>
    <template data-plantilla>
        @include('admin.operaciones.linea', ['indice' => '__indice__', 'linea' => []])
    </template>
    <button type="button" class="rounded-lg border border-gray-300 px-3 py-2 text-sm font-semibold" data-agregar>Agregar producto</button>
</div>
@push('js')
    <script>
        document.querySelectorAll('[data-editor]').forEach(editor => {
            const lineas = editor.querySelector('[data-lineas]');
            let indice = lineas.children.length;
            editor.addEventListener('click', event => {
                if (event.target.hasAttribute('data-agregar') && lineas.children.length < 100) {
                    const nueva = editor.querySelector('[data-plantilla]').content.cloneNode(true);
                    nueva.querySelectorAll('[name]').forEach(campo => {
                        campo.name = campo.name.replace('__indice__', indice);
                    });
                    indice++;
                    lineas.append(nueva);
                    lineas.lastElementChild.querySelector('select').focus();
                }
                const quitar = event.target.closest('[data-quitar]');
                if (quitar && lineas.children.length > 1) {
                    quitar.closest('[data-linea]').remove();
                    lineas.lastElementChild.querySelector('select').focus();
                }
            });
        });
    </script>
@endpush
