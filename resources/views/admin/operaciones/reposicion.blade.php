<x-admin-layout tittle="Reposición por almacén" :breadcrumbs="[['name' => 'Inicio', 'href' => route('admin.dashboard')], ['name' => 'Reposición']]">
    <div class="space-y-5">
        <x-wire-card title="Sugerencias · {{ $almacen?->nombre ?? 'Todos los almacenes' }}">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                <p class="text-sm text-slate-600">La estimación requiere ventas en al menos tres meses. Verifica los pedidos atrasados antes de emitir otra orden.</p>
                <a href="{{ route('admin.reposicion.index', array_filter(['almacen_id' => $almacen?->id, 'solo_riesgos' => $soloRiesgos ? null : 1])) }}"
                    class="ajustes-boton">{{ $soloRiesgos ? 'Ver todas las sugerencias' : 'Ver solo riesgos' }}</a>
            </div>
            <div class="grid gap-3">
                @forelse ($sugerencias as $fila)
                    <article class="rounded-xl border border-slate-200 p-4">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <h2 class="font-semibold text-slate-900">{{ $fila['producto'] }}</h2>
                                <p class="text-sm text-slate-600">{{ $fila['almacen'] }} · {{ $fila['stock'] }} unidades disponibles</p>
                            </div>
                            @if ($fila['riesgo'])
                                <span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-900">Riesgo de agotamiento</span>
                            @endif
                        </div>
                        <dl class="mt-3 grid gap-3 text-sm sm:grid-cols-3">
                            <div><dt class="text-slate-600">Agotamiento estimado</dt>
                                <dd>{{ $fila['fecha_agotamiento'] ? \Carbon\CarbonImmutable::parse($fila['fecha_agotamiento'])->format('d/m/Y') : 'Más de un año' }}</dd></div>
                            <div><dt class="text-slate-600">Unidades por reponer</dt><dd>{{ $fila['reposicion'] }}</dd></div>
                            <div><dt class="text-slate-600">Pedidos abiertos</dt>
                                <dd>{{ $fila['compras_pendientes'] }} unidades @if ($fila['pedidos_atrasados']) · {{ $fila['pedidos_atrasados'] }} pedidos con fecha estimada vencida @endif</dd></div>
                            <div><dt class="text-slate-600">Plazo estimado</dt><dd>{{ $fila['entrega'] }} días
                                @if ($fila['proveedor'] && $puedeComprar)
                                    · {{ $fila['proveedor']['nombre'] }} ({{ $fila['proveedor']['muestras'] }} órdenes)
                                @elseif (!$fila['proveedor'])
                                    · valor de Ajustes
                                @endif
                            </dd></div>
                            @if ($puedeTrasladar && $fila['traslado'])
                                <div><dt class="text-slate-600">Posible traslado</dt>
                                    <dd>{{ $fila['traslado']['cantidad'] }} unidades desde {{ $fila['traslado']['almacen'] }}</dd></div>
                            @endif
                        </dl>
                        <div class="mt-3 flex flex-wrap gap-2">
                            @if ($puedeTrasladar && $fila['traslado'])
                                <a class="ajustes-boton" href="{{ route('admin.transferencias.create', [
                                    'preparar' => 1, 'origen' => $fila['traslado']['almacen_id'],
                                    'destino' => $fila['almacen_id'], 'producto' => $fila['id'],
                                    'cantidad' => $fila['traslado']['cantidad'],
                                ]) }}">Preparar traslado</a>
                            @endif
                            @if ($puedeComprar && $fila['reposicion'] > 0)
                                <a class="ajustes-boton ajustes-boton--primario" href="{{ route('admin.ordenes.index', array_filter([
                                    'almacen_id' => $fila['almacen_id'], 'producto_id' => $fila['id'],
                                    'cantidad' => $fila['reposicion'], 'proveedor_id' => $fila['proveedor']['proveedor_id'] ?? null,
                                ])) }}">Preparar compra</a>
                            @endif
                        </div>
                    </article>
                @empty
                    <p class="rounded-lg bg-slate-50 p-4 text-sm text-slate-600">No hay sugerencias para este alcance. Los productos con poco historial siguen usando los avisos de stock mínimo.</p>
                @endforelse
                {{ $sugerencias->links() }}
            </div>
        </x-wire-card>
        <x-wire-card title="Seguimiento del pronóstico">
            <p class="text-sm text-slate-700">
                {{ $calidad['evaluados'] }} pronósticos a un mes evaluados en los últimos doce meses.
                {{ $calidad['quiebres'] }} con algún quiebre de stock.
            </p>
            <p class="text-sm text-slate-700">
                {{ $calidad['error'] === null ? 'Aún no hay suficientes ventas evaluadas para estimar el error.' : 'Error ponderado: '.$calidad['error'].' %.' }}
                El cálculo usa meses con stock disponible y se actualiza después de cada cierre.
            </p>
            @if (config('control.demo'))
                <p class="mt-2 text-sm text-slate-600">La precisión comercial se mide con ventas de una instalación operativa.</p>
            @endif
        </x-wire-card>
    </div>
</x-admin-layout>
