<x-admin-layout tittle="Espacio y rotación | Control" :breadcrumbs="[
    ['name' => 'Inicio', 'href' => route('admin.dashboard')],
    ['name' => 'Almacenes', 'href' => route('admin.almacenes.index')],
    ['name' => 'Espacio y rotación'],
]">
    @if ($sede)
        <x-slot name="action">
            <form method="get" class="flex flex-wrap items-center gap-2">
                <label for="almacen-espacio" class="text-sm font-medium text-slate-700">Almacén</label>
                <select id="almacen-espacio" name="sede" class="min-w-0 flex-1 rounded-lg border-slate-300 text-sm">
                    @foreach ($sedes as $opcion)
                        <option value="{{ $opcion->id }}" @selected($opcion->is($sede))>{{ $opcion->nombre }}</option>
                    @endforeach
                </select>
                <button class="ajustes-boton whitespace-nowrap">Ver sede</button>
            </form>
        </x-slot>
    @endif
    <div class="mx-auto max-w-7xl space-y-5">
        @session('status') <p role="status" class="rounded-lg bg-emerald-50 px-4 py-3 text-emerald-900">{{ $value }}</p> @endsession
        <x-validation-errors />
        @if (!$sede)
            <x-wire-card><p class="text-sm text-slate-600">Aún no tienes un almacén activo disponible.</p></x-wire-card>
        @else
            @php
                $libres = $zonas->where('en_servicio', true)->sum(fn ($zona) => $zona->capacidad - $zona->ocupadas - $zona->reservadas);
                $zonasActivas = $zonas->where('en_servicio', true);
                $pendientes = $sinUbicar->sum('pendiente');
            @endphp
            <div class="grid gap-3 sm:grid-cols-3">
                <a href="#zonas" class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-emerald-950">
                    <div class="text-2xl font-semibold">{{ $libres }}</div><div class="text-sm">Posiciones libres</div>
                </a>
                <a href="#lotes" class="rounded-xl border border-sky-200 bg-sky-50 p-4 text-sky-950">
                    <div class="text-2xl font-semibold">{{ $pendientes + $enRecepcion }}</div><div class="text-sm">Unidades por ubicar</div>
                </a>
                <a href="#lotes" class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-amber-950">
                    <div class="text-2xl font-semibold">{{ $porVencer }}</div><div class="text-sm">Lotes que vencen en 30 días</div>
                </a>
            </div>

            <section id="zonas" class="scroll-mt-24 space-y-3">
                <div class="flex flex-wrap items-end justify-between gap-2">
                    <h2 class="text-lg font-semibold">Zonas del almacén</h2>
                    @can('gestionar-catalogos')
                        <details class="rounded-lg border border-slate-200 bg-white p-3">
                            <summary class="cursor-pointer text-sm font-semibold">Nueva zona</summary>
                            <form action="{{ route('admin.espacio.zonas', $sede) }}" method="post" class="mt-3 grid gap-3 sm:grid-cols-2">
                                @csrf
                                <input type="hidden" name="en_servicio" value="1">
                                <x-wire-input label="Nombre" name="nombre" placeholder="Estantería A" maxlength="80" required />
                                <x-wire-input label="Tipo de almacenamiento" name="tipo" placeholder="Estante, pallet, piso…" maxlength="80" required />
                                <x-wire-input label="Capacidad en posiciones" name="capacidad" type="number" min="1" required />
                                <div class="flex items-end"><button class="ajustes-boton ajustes-boton--primario">Crear zona</button></div>
                            </form>
                        </details>
                    @endcan
                </div>
                <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                    @forelse ($zonas as $zona)
                        @php
                            $disponibles = $zona->capacidad - $zona->ocupadas - $zona->reservadas;
                            $usado = round(100 * $zona->ocupadas / $zona->capacidad, 2);
                            $reservado = round(100 * $zona->reservadas / $zona->capacidad, 2);
                        @endphp
                        <article id="zona-{{ $zona->id }}" class="scroll-mt-24 rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                            <div class="flex items-start justify-between gap-3">
                                <div><h3 class="font-semibold">{{ $zona->nombre }}</h3><p class="text-sm text-slate-600">{{ $zona->tipo }}</p></div>
                                <span @class(['rounded-full px-2 py-1 text-xs font-medium', 'bg-emerald-100 text-emerald-900' => $disponibles > 0,
                                    'bg-amber-100 text-amber-900' => $disponibles <= 0])>{{ !$zona->en_servicio ? 'Fuera de servicio' : ($disponibles > 0 ? $disponibles.' libres' : 'Zona llena') }}</span>
                            </div>
                            <div class="mt-4 flex h-3 overflow-hidden rounded-full bg-slate-100" aria-hidden="true">
                                <span class="bg-sky-600" style="width: {{ $usado }}%"></span>
                                <span class="bg-amber-400" style="width: {{ $reservado }}%"></span>
                            </div>
                            <p class="mt-2 text-xs text-slate-600">{{ $zona->ocupadas }} ocupadas · {{ $zona->reservadas }} reservadas · {{ $zona->capacidad }} totales</p>
                            <details class="mt-4 border-t border-slate-100 pt-3">
                                <summary class="cursor-pointer text-sm font-semibold">Reservas y capacidad</summary>
                                <div class="mt-3 space-y-3">
                                    @foreach ($reservas->get($zona->id, []) as $reserva)
                                        <form method="post" action="{{ route('admin.espacio.liberar', [$sede, $reserva->id]) }}" class="flex items-center justify-between gap-2 text-sm">
                                            @csrf
                                            <span>{{ $reserva->posiciones }} · {{ $reserva->motivo }}</span>
                                            <button class="ajustes-boton">Liberar</button>
                                        </form>
                                    @endforeach
                                    @if ($zona->en_servicio)
                                    <form method="post" action="{{ route('admin.espacio.reservar', $sede) }}" class="grid gap-3">
                                        @csrf <input type="hidden" name="zona_id" value="{{ $zona->id }}">
                                        <x-wire-input name="posiciones" label="Posiciones para reservar" type="number" min="1" required />
                                        <x-wire-input name="motivo" label="Motivo de la reserva" maxlength="180" required />
                                        <button class="ajustes-boton justify-self-start">Reservar espacio</button>
                                    </form>
                                    @endif
                                    @can('gestionar-catalogos')
                                        <form method="post" action="{{ route('admin.espacio.zonas', $sede) }}" class="grid gap-3 border-t border-slate-100 pt-3">
                                            @csrf <input type="hidden" name="zona_id" value="{{ $zona->id }}">
                                            <x-wire-input name="nombre" label="Nombre" :value="$zona->nombre" maxlength="80" required />
                                            <x-wire-input name="tipo" label="Tipo de almacenamiento" :value="$zona->tipo" maxlength="80" required />
                                            <x-wire-input name="capacidad" label="Capacidad total" :value="$zona->capacidad" type="number" min="1" required />
                                            <x-wire-native-select name="en_servicio" label="Estado de la zona">
                                                <option value="1" @selected($zona->en_servicio)>En servicio</option>
                                                <option value="0" @selected(!$zona->en_servicio)>Fuera de servicio</option>
                                            </x-wire-native-select>
                                            <button class="ajustes-boton justify-self-start">Actualizar zona</button>
                                        </form>
                                    @endcan
                                </div>
                            </details>
                        </article>
                    @empty
                        <p class="text-sm text-slate-600">Crea la primera zona para empezar a ubicar productos.</p>
                    @endforelse
                </div>
                @if ($zonas->isNotEmpty())
                    <p class="text-xs text-slate-600">Una posición puede ser un hueco de estantería o un espacio para pallet, según la zona.</p>
                @endif
            </section>

            <section id="lotes" class="scroll-mt-24 rounded-xl border border-slate-200 bg-white p-4 sm:p-5">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="text-lg font-semibold">Lotes y ubicaciones</h2>
                    <form method="get" class="flex flex-wrap items-end gap-2">
                        <input type="hidden" name="sede" value="{{ $sede->id }}">
                        <x-wire-input name="buscar" label="Buscar producto o lote" :value="$buscar" maxlength="100" />
                        <button class="ajustes-boton">Buscar</button>
                    </form>
                </div>
                @if ($zonasActivas->isNotEmpty() && $pendientes)
                    <details class="my-4 rounded-lg bg-sky-50 p-3">
                        <summary class="cursor-pointer text-sm font-semibold text-sky-950">Ubicar unidades pendientes</summary>
                        @include('admin.almacenes.espacio-ubicar', ['lote' => null])
                    </details>
                @endif
                <div class="mt-3 divide-y divide-slate-100">
                    @forelse ($lotesLista as $lote)
                        <details id="lote-{{ $lote->id }}" class="scroll-mt-24 py-3" @if ($loteElegido === $lote->id) open @endif>
                            <summary class="cursor-pointer text-sm">
                                <span class="font-semibold">{{ $lote->producto }}</span>
                                <span class="text-slate-600">· {{ $lote->codigo ?: 'Lote '.$lote->id }} · {{ $lote->zona ?? 'Por ubicar' }} · {{ $lote->cantidad }} unidades</span>
                                @if ($lote->bloqueado)
                                    <span class="rounded-full bg-amber-100 px-2 py-1 text-xs font-semibold text-amber-900">En revisión</span>
                                @elseif ($lote->vence && $lote->vence < today()->toDateString())
                                    <span class="rounded-full bg-red-100 px-2 py-1 text-xs font-semibold text-red-900">Vencido</span>
                                @endif
                            </summary>
                            <p class="mt-2 text-sm text-slate-600">Ingreso {{ $lote->ingreso ?? 'pendiente' }} · Vence {{ $lote->vence ?? 'sin fecha registrada' }}</p>
                            @if ($zonasActivas->isNotEmpty())
                                @include('admin.almacenes.espacio-ubicar', ['lote' => $lote])
                            @endif
                        </details>
                    @empty
                        <p class="py-3 text-sm text-slate-600">No hay lotes para esta búsqueda.</p>
                    @endforelse
                </div>
                {{ $lotesLista->links() }}
            </section>

            @can('gestionar-catalogos')
                <details class="rounded-xl border border-slate-200 bg-white p-4 sm:p-5">
                    <summary class="cursor-pointer text-lg font-semibold">Reglas por producto</summary>
                    <form method="post" action="{{ route('admin.espacio.reglas', $sede) }}" class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3"
                        x-data="{ reglas: @js($reglas), regla: {} }">
                        @csrf
                        <x-wire-native-select name="producto_id" label="Producto" x-on:change="regla = reglas[$event.target.value] || {}" required>
                            <option value="">Selecciona un producto</option>
                            @foreach ($productos as $producto)
                                <option value="{{ $producto->id }}">{{ $producto->nombre }}</option>
                            @endforeach
                        </x-wire-native-select>
                        <x-wire-native-select name="rotacion" label="Regla de salida" x-bind:value="regla.rotacion || 'fifo'">
                            <option value="fifo">FIFO · primero el más antiguo</option>
                            <option value="fefo">FEFO · primero el que antes vence</option>
                            <option value="manual">Selección manual del lote</option>
                        </x-wire-native-select>
                        <x-wire-native-select name="habilitado" label="Nuevas entradas" x-bind:value="regla.habilitado ?? 1">
                            <option value="1">Permitidas</option><option value="0">Bloqueadas para esta sede</option>
                        </x-wire-native-select>
                        <x-wire-input name="minimo" label="Stock mínimo de referencia" type="number" min="0" x-bind:value="regla.minimo ?? ''" />
                        <x-wire-input name="maximo" label="Stock máximo de referencia" type="number" min="1" x-bind:value="regla.maximo ?? ''" />
                        <div class="flex items-end"><button class="ajustes-boton ajustes-boton--primario">Guardar regla</button></div>
                    </form>
                    @if ($reglas->isNotEmpty())
                        <ul class="mt-4 divide-y divide-slate-100 text-sm">
                            @foreach ($productos->whereIn('id', $reglas->keys()) as $producto)
                                @php($regla = $reglas[$producto->id])
                                @php($saldo = $saldos->firstWhere('producto_id', $producto->id)->cantidad ?? 0)
                                <li class="py-2">{{ $producto->nombre }} · {{ \App\Services\EspacioAlmacen::REGLAS[$regla->rotacion] }} · {{ $saldo }} unidades
                                    @if ($regla->maximo !== null && $saldo > $regla->maximo)<span class="ml-1 text-amber-900">Sobre el máximo</span>@endif
                                    @if ($regla->minimo !== null && $saldo <= $regla->minimo)<span class="ml-1 text-amber-900">En el mínimo o por debajo</span>@endif
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </details>
            @endcan

            <details id="historial" class="scroll-mt-24 rounded-xl border border-slate-200 bg-white p-4 sm:p-5" @if (request()->has('historial')) open @endif>
                <summary class="cursor-pointer text-lg font-semibold">Historial de lotes</summary>
                <ol class="mt-3 divide-y divide-slate-100 text-sm">
                    @forelse ($historial as $evento)
                        <li class="py-3">
                            <span class="text-xs text-slate-600">{{ $evento->created_at }} @if($evento->usuario) · {{ $evento->usuario }} @endif</span>
                            <p>{{ ucfirst(str_replace('_', ' ', $evento->accion)) }} · {{ $evento->producto }} · {{ $evento->cantidad }} unidades
                                @if($evento->zona) · {{ $evento->zona }} @endif
                                @if($evento->codigo) · Lote {{ $evento->codigo }} @endif
                            </p>
                            @if($evento->motivo)<p class="text-slate-600">{{ $evento->motivo }}</p>@endif
                        </li>
                    @empty
                        <li class="text-slate-600">Todavía no hay movimientos de lotes.</li>
                    @endforelse
                </ol>
                {{ $historial->links() }}
            </details>
        @endif
    </div>
</x-admin-layout>
