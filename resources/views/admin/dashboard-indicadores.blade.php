<div class="grid grid-cols-1 gap-6 lg:grid-cols-2 mb-8">
    @if ($modulos->visible('inventario'))
    <x-wire-card title="Existencias y reposición">
        <p class="mb-4">Valorización del inventario <strong>Bs. {{ number_format($stats['valor_stock'], 2) }}</strong></p>
        <ul class="divide-y divide-gray-100">
            @forelse ($alertas as $alerta)
                <li class="py-2 flex justify-between gap-2">
                    <span>{{ $alerta->producto }}<small class="block text-gray-600">{{ $alerta->almacen }}</small></span>
                    <span class="text-red-700">{{ $alerta->cantidad == 0 ? 'Agotado' : 'Stock bajo' }} · {{ $alerta->cantidad }}/{{ $alerta->stock_minimo }}</span>
                </li>
            @empty
                <li>Las existencias superan los mínimos configurados.</li>
            @endforelse
        </ul>
    </x-wire-card>
    @endif
    @if ($mostrarVentas)
    <x-wire-card title="Rotación por categoría">
        <p class="text-sm text-gray-600 mb-3">Unidades vendidas en los últimos 30 días</p>
        <ul class="divide-y divide-gray-100">
            @forelse ($rotacion as $fila)
                <li class="py-2 flex justify-between gap-2"><span>{{ $fila->categoria }}</span><strong>{{ $fila->unidades }}</strong></li>
            @empty
                <li>Sin ventas en el período.</li>
            @endforelse
        </ul>
    </x-wire-card>
    @endif
</div>

@if ($mostrarPronostico && $ai_projections)
@push('js')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const formulario = document.getElementById('comparar-demanda');
        const buscador = document.getElementById('producto-busqueda');
        const selector = document.getElementById('producto-selector');
        const aviso = document.getElementById('comparacion-aviso');
        const contenido = document.getElementById('comparacion-contenido');
        const filas = document.getElementById('comparacion-filas');
        const canvas = document.getElementById('demandChart');
        const modelo = document.getElementById('modelo-info-text');
        const textoReposicion = document.getElementById('reposicion-texto');
        const enlaceOrden = document.getElementById('reposicion-orden');
        const datos = {{ Illuminate\Support\Js::from($ai_projections) }};
        const sugeridos = {{ Illuminate\Support\Js::from($productosIniciales) }}.map(String);
        const almacen = {{ Illuminate\Support\Js::from($sucursalActual?->id) }};
        const rutaOrden = {{ Illuminate\Support\Js::from(route('admin.ordenes.index')) }};
        const porId = new Map(datos.map(serie => [String(serie.id), serie]));
        const colores = ['#1d4ed8', '#b45309', '#0f766e', '#a21caf'];
        const numero = new Intl.NumberFormat(document.documentElement.lang || 'es', { maximumFractionDigits: 2 });
        let elegidos = [...sugeridos];
        let grafico;

        function actualizarOpciones() {
            const consulta = buscador.value.trim().toLocaleLowerCase();
            const coincidencias = datos.filter(serie => !elegidos.includes(String(serie.id))
                && serie.producto.toLocaleLowerCase().includes(consulta));
            selector.replaceChildren(...coincidencias.map(serie => new Option(serie.producto, serie.id)));
            if (!coincidencias.length) selector.add(new Option('No hay productos disponibles', ''));
        }

        function mostrarDetalle(serie) {
            const reposicion = serie?.reposicion;
            modelo.textContent = serie && serie.meses_con_ventas > 0
                ? serie.modelo + (serie.mape === null ? ' · MAPE no disponible' : ' · MAPE retrospectivo ' + serie.mape + '%')
                : '';
            textoReposicion.textContent = reposicion
                ? (reposicion.meses >= 3
                    ? 'Reposición orientativa para ' + reposicion.dias_cobertura + ' días: ' + reposicion.reposicion
                        + ' unidades. Stock actual: ' + reposicion.stock + '. Compras pendientes: ' + reposicion.compras_pendientes + '.'
                    : 'Se necesitan ventas en al menos tres meses para sugerir reposición.')
                : '';
            if (enlaceOrden) {
                enlaceOrden.hidden = !reposicion || reposicion.reposicion <= 0;
                if (!enlaceOrden.hidden) {
                    const destino = new URL(rutaOrden, location.href);
                    destino.searchParams.set('producto_id', serie.id);
                    if (almacen) destino.searchParams.set('almacen_id', almacen);
                    destino.searchParams.set('cantidad', reposicion.reposicion);
                    enlaceOrden.href = destino.href;
                }
            }
        }

        function mostrarFila(serie, color) {
            const fila = filas.insertRow();
            const nombre = fila.insertCell();
            nombre.className = 'px-2 py-2 font-medium';
            const marca = document.createElement('span');
            marca.className = 'mr-2 inline-block h-2.5 w-2.5 rounded-full';
            marca.style.backgroundColor = color;
            marca.setAttribute('aria-hidden', 'true');
            nombre.append(marca, serie.producto);
            for (const unidades of serie.proyeccion) {
                const celda = fila.insertCell();
                celda.className = 'px-2 py-2 text-right tabular-nums';
                celda.textContent = serie.meses_con_ventas > 0 ? numero.format(unidades) : '—';
            }
            const estado = fila.insertCell();
            estado.className = 'px-2 py-2 text-slate-600';
            if (serie.en_riesgo || serie.meses_con_ventas === 0) {
                const nota = document.createElement('span');
                nota.className = serie.en_riesgo ? 'inline-block rounded-full bg-amber-100 px-2 py-1 text-xs font-medium text-amber-900' : 'text-xs';
                nota.textContent = serie.en_riesgo ? 'Riesgo de agotamiento' : 'Sin ventas registradas';
                estado.append(nota);
            } else {
                estado.textContent = '—';
            }
            const accion = fila.insertCell();
            accion.className = 'px-2 py-2 text-right';
            const quitar = document.createElement('button');
            quitar.type = 'button';
            quitar.textContent = 'Quitar';
            quitar.className = 'text-xs font-semibold text-blue-800 underline';
            quitar.setAttribute('aria-label', 'Quitar ' + serie.producto);
            quitar.addEventListener('click', () => {
                elegidos = elegidos.filter(id => id !== String(serie.id));
                mostrar();
                buscador.focus();
            });
            accion.append(quitar);
        }

        function mostrar() {
            actualizarOpciones();
            const seleccion = elegidos.map(id => porId.get(id));
            contenido.hidden = !seleccion.length;
            aviso.textContent = seleccion.length ? '' : 'Agrega productos para ver la comparación.';
            filas.replaceChildren();
            mostrarDetalle(seleccion.length === 1 ? seleccion[0] : null);
            const lineas = [];
            seleccion.forEach((serie, indice) => {
                const color = colores[indice];
                mostrarFila(serie, color);
                if (!serie.meses_con_ventas) return;
                const desdeCorte = valores => [...Array(11).fill(null), serie.historico[11], ...valores];
                lineas.push(
                    {label: serie.producto + ' · Ventas', data: [...serie.historico, null, null, null], borderColor: color},
                    {label: serie.producto + ' · Pronóstico', data: desdeCorte(serie.proyeccion), borderColor: color, borderDash: [5, 5]}
                );
                if (seleccion.length === 1 && serie.experimental) {
                    lineas.push({label: 'Random Forest + LSTM (experimental)', data: desdeCorte(serie.experimental),
                        borderColor: '#0f766e', borderDash: [2, 3]});
                }
            });
            grafico?.destroy();
            grafico = null;
            canvas.parentElement.hidden = !lineas.length;
            if (lineas.length) {
                grafico = new window.Chart(canvas, {
                    type: 'line',
                    data: {labels: seleccion[0].labels, datasets: lineas},
                    options: {
                        maintainAspectRatio: false,
                        interaction: {mode: 'index', intersect: false},
                        plugins: {legend: {display: seleccion.length === 1}},
                        scales: {y: {beginAtZero: true, title: {display: true, text: 'Unidades'}}},
                    },
                });
            }
        }

        buscador.addEventListener('input', actualizarOpciones);
        formulario.addEventListener('submit', evento => {
            evento.preventDefault();
            if (!selector.value) return;
            if (elegidos.length >= colores.length) {
                aviso.textContent = 'Quita un producto para agregar otro a la comparación.';
                return;
            }
            elegidos.push(selector.value);
            buscador.value = '';
            mostrar();
        });
        document.getElementById('productos-sugeridos')?.addEventListener('click', () => {
            elegidos = [...sugeridos];
            buscador.value = '';
            mostrar();
        });
        mostrar();
    });
</script>
@endpush
@endif
