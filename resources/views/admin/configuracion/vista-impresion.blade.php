<div id="vista-impresion" class="mt-6 border-t border-slate-200 pt-5">
    <h3 class="text-base font-semibold text-slate-900">Vista previa de impresión</h3>
    <p class="mt-1 text-sm text-slate-600">Los ejemplos se actualizan al cambiar los ajustes. La fecha y la hora se muestran en formato de 24 horas.</p>
    <div class="mt-4 grid gap-4 xl:grid-cols-2">
        <figure class="min-w-0 rounded-xl border border-slate-200 bg-slate-50 p-3 sm:p-4">
            <figcaption class="mb-3 flex flex-wrap items-center justify-between gap-2 text-sm font-semibold text-slate-900">
                Hoja de reporte <span data-formato-papel class="font-normal text-slate-600"></span>
            </figcaption>
            <div data-hoja class="mx-auto max-w-full break-words border border-slate-200 bg-white p-3 text-[11px] text-slate-800 shadow-sm">
                <header data-color-impresion class="flow-root border-t-4 pt-2">
                    <canvas data-logo-impresion width="48" height="48" class="float-right ms-2 size-9" aria-hidden="true"></canvas>
                    <p class="text-sm font-bold">Stock actual</p>
                    <p data-impresion="empresa" class="font-semibold"></p>
                    <p class="mt-1 text-slate-600">Emitido el {{ now()->format('d/m/Y H:i') }}</p>
                </header>
                <p class="my-3 bg-slate-100 px-2 py-1">2 registros</p>
                <table class="w-full text-left">
                    <thead class="bg-slate-800 text-white">
                        <tr><th scope="col" class="px-2 py-1.5">Producto</th><th scope="col" class="px-2 py-1.5 text-right">Stock</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        <tr><td class="px-2 py-1.5">Papel A4</td><td class="px-2 py-1.5 text-right">32</td></tr>
                        <tr><td class="px-2 py-1.5">Carpeta A4</td><td class="px-2 py-1.5 text-right">18</td></tr>
                    </tbody>
                </table>
                <p data-impresion="pie" class="mt-3 text-slate-600"></p>
            </div>
        </figure>
        <figure class="min-w-0 rounded-xl border border-slate-200 bg-slate-50 p-3 sm:p-4">
            <figcaption class="mb-3 flex flex-wrap items-center justify-between gap-2 text-sm font-semibold text-slate-900">
                Comprobante de venta <span data-formato-ticket class="font-normal text-slate-600"></span>
            </figcaption>
            <div data-ticket class="mx-auto max-w-full break-words border border-slate-200 bg-white p-3 text-[11px] text-slate-800 shadow-sm">
                <header data-color-impresion class="border-t-4 pt-2 text-center">
                    <canvas data-logo-impresion width="48" height="48" class="mx-auto size-9" aria-hidden="true"></canvas>
                    <p data-impresion="empresa" class="text-sm font-bold"></p>
                    <p data-impresion="nit"></p>
                    <p data-impresion="direccion"></p>
                    <p data-impresion="telefono"></p>
                </header>
                <div class="my-2 border-y border-dashed border-slate-400 py-2">
                    <p class="font-semibold" data-impresion="serie_venta"></p>
                    <p>{{ now()->format('d/m/Y H:i') }}</p>
                    <p>Cliente de ejemplo</p>
                </div>
                <table class="w-full text-left">
                    <thead>
                        <tr><th scope="col">Cant.</th><th scope="col">Artículo</th><th scope="col" class="text-right">P. U.</th><th scope="col" class="text-right">Importe</th></tr>
                    </thead>
                    <tbody class="border-y border-slate-200">
                        <tr><td class="py-1">2</td><td>Papel A4</td><td class="text-right">35.00</td><td class="text-right">70.00</td></tr>
                    </tbody>
                </table>
                <p class="my-2 text-right font-bold">Total Bs. 70.00</p>
                <p data-impresion="pie" class="text-center"></p>
            </div>
            <p class="mt-3 text-center text-xs text-slate-600">Ejemplo de numeración de compra <strong data-impresion="serie_compra"></strong></p>
        </figure>
    </div>
</div>

@push('js')
    <script>
        (() => {
            const formulario = document.getElementById('ajustes-generales');
            const vista = document.getElementById('vista-impresion');
            const valor = nombre => formulario.elements.namedItem(nombre).value.trim();
            const marcado = nombre => formulario.querySelector(`input[type="checkbox"][name="${nombre}"]`).checked;

            function actualizar() {
                const carta = valor('papel') === 'letter';
                const ancho = valor('ticket') === '58' ? 58 : 80;
                const hoja = vista.querySelector('[data-hoja]');
                hoja.style.width = carta ? '16.45rem' : '16rem';
                hoja.style.aspectRatio = carta ? '216 / 279' : '210 / 297';
                vista.querySelector('[data-formato-papel]').textContent = carta ? 'Carta · 216 × 279 mm' : 'A4 · 210 × 297 mm';
                vista.querySelector('[data-ticket]').style.width = ancho + 'mm';
                vista.querySelector('[data-formato-ticket]').textContent = ancho + ' mm';

                vista.querySelectorAll('[data-impresion]').forEach(elemento => {
                    const nombre = elemento.dataset.impresion;
                    const texto = valor(nombre);
                    elemento.textContent = texto && ({
                        nit: 'NIT ' + texto,
                        serie_compra: texto + '-1',
                        serie_venta: 'Comprobante de venta ' + texto + '-1',
                    }[nombre] ?? texto);
                    elemento.hidden = !texto;
                });
                vista.querySelectorAll('[data-color-impresion]').forEach(elemento => elemento.style.borderColor = valor('color'));
                vista.querySelectorAll('[data-logo-impresion]').forEach(logo => {
                    logo.hidden = !marcado('mostrar_logo') || !marcado('logo_reportes');
                });
            }

            formulario.addEventListener('input', actualizar);
            formulario.addEventListener('change', actualizar);
            actualizar();
        })();
    </script>
@endpush
