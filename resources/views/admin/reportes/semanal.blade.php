<x-admin-layout tittle="Resumen semanal de inventario" :breadcrumbs="[['name' => 'Inicio', 'href' => route('admin.dashboard')], ['name' => 'Resumen semanal']]">
    <div class="space-y-5">
        @include('admin.operaciones.avisos')
        <x-wire-card title="Resumen semanal de inventario">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <p class="font-semibold text-slate-900">{{ $alcance }}</p>
                    <p class="mt-1 text-sm text-slate-700">
                        Semana cerrada del {{ $datos['desde']->format('d/m/Y') }} al {{ $datos['hasta']->format('d/m/Y') }}.
                        Los conteos pendientes y atrasos corresponden al {{ $datos['corte']->format('d/m/Y H:i') }}.
                    </p>
                </div>
                @if ($almacenes !== null)
                    <form method="get" action="{{ route('admin.reportes.semanal') }}" class="flex flex-wrap items-end gap-2">
                        <label class="text-sm text-slate-700">Almacén
                            <select name="almacen_id" class="mt-1 block rounded-lg border-slate-300 text-sm">
                                <option value="">Todos los almacenes</option>
                                @foreach ($almacenes as $sede)
                                    <option value="{{ $sede->id }}" @selected($sede->id === $almacen?->id)>{{ $sede->nombre }}</option>
                                @endforeach
                            </select>
                        </label>
                        <button class="ajustes-boton">Aplicar filtro</button>
                    </form>
                @endif
            </div>
            <dl class="mt-5 grid gap-3 sm:grid-cols-3">
                @foreach ([
                    'quiebres' => ['Quiebres de stock', 'Posiciones que llegaron a saldo cero durante la semana.'],
                    'conteos' => ['Conteos pendientes', 'Conteos físicos que esperan revisión al generar el resumen.'],
                    'atrasos' => ['Órdenes atrasadas', 'Órdenes abiertas con saldo fuera de la fecha prevista o estimada.'],
                ] as $campo => [$nombre, $detalle])
                    <div class="rounded-lg border border-slate-200 bg-slate-50 p-4">
                        <dt class="text-sm font-semibold text-slate-700">{{ $nombre }}</dt>
                        <dd class="my-1 text-2xl font-semibold text-slate-900">{{ $datos[$campo] ?? '—' }}</dd>
                        <dd class="text-xs text-slate-600">{{ $datos[$campo] === null ? 'Módulo desactivado.' : $detalle }}</dd>
                        @if ($campo === 'atrasos' && $datos['unidades_atrasadas'] !== null)
                            <dd class="mt-2 text-sm font-medium text-slate-800">{{ $datos['unidades_atrasadas'] }} unidades en líneas atrasadas</dd>
                        @endif
                    </div>
                @endforeach
            </dl>
            <form method="post" action="{{ route('admin.reportes.semanal.redactar') }}" class="mt-4">
                @csrf
                <input type="hidden" name="almacen_id" value="{{ $almacen?->id }}">
                <button class="ajustes-boton ajustes-boton--primario">Redactar resumen</button>
            </form>
        </x-wire-card>
        @if ($borrador)
            <x-borrador-operativo id="texto-resumen-semanal" titulo="Resumen para compartir" :borrador="$borrador" />
        @endif
    </div>
</x-admin-layout>
