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
    @if ($modulos->visible('ventas'))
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

@if ($modulos->visible('pronostico'))
@push('js')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const selector = document.getElementById('producto-selector');
        const datos = {{ Illuminate\Support\Js::from($ai_projections) }};
        const canvas = document.getElementById('demandChart');
        const enlaceOrden = document.getElementById('reposicion-orden');
        const etiqueta = {{ Illuminate\Support\Js::from(config('control.demo') ? 'Ventas ficticias' : 'Ventas registradas') }};
        let grafico;

        function mostrar() {
            const serie = datos[Number(selector.value)];
            const reposicion = serie?.reposicion;
            if (enlaceOrden) {
                enlaceOrden.hidden = !reposicion || reposicion.reposicion <= 0;
                if (!enlaceOrden.hidden) {
                    const destino = new URL({{ Illuminate\Support\Js::from(route('admin.ordenes.index')) }}, location.href);
                    destino.searchParams.set('producto_id', serie.id);
                    const almacen = {{ Illuminate\Support\Js::from($sucursalActual?->id) }};
                    if (almacen) destino.searchParams.set('almacen_id', almacen);
                    destino.searchParams.set('cantidad', reposicion.reposicion);
                    enlaceOrden.href = destino.href;
                }
            }
            if (!serie) {
                document.getElementById('modelo-info-text').textContent = 'Agregue productos para visualizar la demanda.';
                return;
            }
            const mape = serie.mape === null ? 'Datos insuficientes para calcular MAPE' : `MAPE retrospectivo ${serie.mape}%`;
            document.getElementById('modelo-info-text').textContent = `${serie.modelo} · ${mape}`;
            document.getElementById('reposicion-texto').textContent = reposicion
                ? (reposicion.meses >= 3
                    ? `Reposición orientativa para ${reposicion.dias_cobertura} días: ${reposicion.reposicion} unidades. Stock actual: ${reposicion.stock}. Compras pendientes: ${reposicion.compras_pendientes}.`
                    : 'Se necesitan ventas en al menos tres meses para sugerir reposición.')
                : '';
            const desdeCorte = proyeccion => [...Array(11).fill(null), serie.historico[11], ...proyeccion];
            const series = [
                {label: etiqueta, data: [...serie.historico, null, null, null], borderColor: '#2563eb'},
                {label: 'Demanda estimada', data: desdeCorte(serie.proyeccion), borderColor: '#7c3aed', borderDash: [5, 5]},
            ];
            if (serie.experimental) {
                series.push({label: 'Random Forest + LSTM (experimental)', data: desdeCorte(serie.experimental),
                    borderColor: '#0d9488', borderDash: [2, 3]});
            }
            grafico?.destroy();
            grafico = new window.Chart(canvas, {
                type: 'line',
                data: {
                    labels: serie.labels,
                    datasets: series,
                },
                options: {
                    maintainAspectRatio: false,
                    interaction: {mode: 'index', intersect: false},
                    scales: {y: {beginAtZero: true, title: {display: true, text: 'Unidades'}}},
                },
            });
        }

        selector.addEventListener('change', mostrar);
        mostrar();
    });
</script>
@endpush
@endif
