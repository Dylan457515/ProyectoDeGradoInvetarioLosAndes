@if ($resumenInicio['tarjetas'])
    <section aria-label="Indicadores operativos" class="mb-6 grid grid-cols-1 gap-3 min-[420px]:grid-cols-2 lg:grid-cols-4">
        @foreach ($resumenInicio['tarjetas'] as [$etiqueta, $valor, $href, $tono, $icono])
            <a href="{{ $href }}" @class([
                'flex items-center justify-between gap-2 rounded-xl border p-4 shadow-sm transition focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2',
                'border-amber-200 bg-amber-50 text-amber-950 hover:bg-amber-100' => $tono === 'amber',
                'border-red-200 bg-red-50 text-red-950 hover:bg-red-100' => $tono === 'red',
                'border-blue-200 bg-blue-50 text-blue-950 hover:bg-blue-100' => $tono === 'blue',
            ])>
                <span>
                    <span class="block text-xs font-bold uppercase">{{ $etiqueta }}</span>
                    <span class="block text-2xl font-black">{{ $valor }}</span>
                </span>
                <span @class([
                    'flex shrink-0 items-center justify-center rounded-full p-3 text-white',
                    'bg-orange-500' => $tono === 'amber',
                    'bg-red-600' => $tono === 'red',
                    'bg-blue-500' => $tono === 'blue',
                ]) aria-hidden="true"><i class="fa-solid fa-{{ $icono }} fa-fw fa-lg"></i></span>
            </a>
        @endforeach
    </section>

    <div @class(['mb-6 grid gap-4', 'xl:grid-cols-2' => $resumenInicio['ocupacion'] !== null])>
        @if ($resumenInicio['ocupacion'] !== null)
            <section class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm" aria-labelledby="titulo-ocupacion">
                <h2 id="titulo-ocupacion" class="font-semibold text-slate-900">{{ $sucursalActual ? 'Ocupación por zona' : 'Ocupación por almacén' }}</h2>
                <div class="mt-3 max-h-72 space-y-4 overflow-y-auto">
                    @forelse ($resumenInicio['ocupacion'] as $fila)
                        <a href="{{ $fila['href'] }}" class="block rounded p-1 hover:bg-slate-50">
                            <div class="flex flex-wrap items-center justify-between gap-1 text-sm">
                                <span class="font-medium text-slate-900">{{ $fila['nombre'] }}</span>
                                <span class="text-slate-600">{{ $fila['capacidad'] ? $fila['libres'].' libres de '.$fila['capacidad'] : 'Sin zonas en servicio' }}</span>
                            </div>
                            @if ($fila['capacidad'])
                            <div class="mt-2 flex h-2.5 overflow-hidden rounded-full bg-slate-100" aria-hidden="true">
                                <span class="bg-sky-600" style="width: {{ 100 * $fila['ocupadas'] / $fila['capacidad'] }}%"></span>
                                <span class="bg-amber-400" style="width: {{ 100 * $fila['reservadas'] / $fila['capacidad'] }}%"></span>
                            </div>
                            <span class="mt-1 block text-xs text-slate-600">{{ $fila['ocupadas'] }} ocupadas · {{ $fila['reservadas'] }} reservadas</span>
                            @endif
                        </a>
                    @empty
                        <p class="text-sm text-slate-600">Aún no hay zonas en servicio en esta vista.</p>
                        <a href="{{ route('admin.espacio.index', ['sede' => $sucursalActual?->id]) }}" class="inline-block text-sm font-semibold text-blue-800 underline">Ir a Espacio y rotación</a>
                    @endforelse
                </div>
            </section>
        @endif

        <section class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm" aria-labelledby="titulo-pendientes">
            <h2 id="titulo-pendientes" class="font-semibold text-slate-900">Pendientes de hoy</h2>
            <ul data-pendientes-inicio class="mt-2 divide-y divide-slate-100">
                @forelse ($resumenInicio['pendientes'] as [$tipo, $titulo, $detalle, $sedeNombre, $href])
                    <li data-tipo="{{ $tipo }}">
                        <a href="{{ $href }}" class="flex flex-wrap items-center justify-between gap-1 rounded px-1 py-2 hover:bg-slate-50">
                            <span class="text-sm">
                                <span class="font-medium text-slate-900">{{ $titulo }}</span>
                                <span class="block text-slate-600">{{ $detalle }}</span>
                            </span>
                            @if (!$sucursalActual && $sedeNombre)
                                <span class="text-xs font-medium text-slate-600">{{ $sedeNombre }}</span>
                            @endif
                        </a>
                    </li>
                @empty
                    <li class="pt-2 text-sm text-slate-600">No hay pendientes por revisar en esta vista.</li>
                @endforelse
            </ul>
        </section>
    </div>
@endif
