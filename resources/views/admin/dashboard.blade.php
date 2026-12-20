<x-admin-layout 
tittle="Inicio | Control Inventarios"
:breadcrumbs="[
    [
        'name' => 'Inicio',
    ]
]">

    <!-- Context Banner -->
    <div class="mb-6 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 bg-white p-4 rounded-xl border border-gray-200 shadow-sm">
        <div class="flex items-center gap-3">
            <div class="p-2.5 bg-blue-50 text-blue-600 rounded-lg border border-blue-100">
                <i class="fa-solid fa-store fa-lg"></i>
            </div>
            <div>
                <h1 class="text-base font-bold text-gray-800">
                    {{ app(\App\Services\Marca::class)->datos()['empresa'] }} &bull; {{ $sucursalActual?->nombre ?? 'Inventario general' }}
                </h1>
                <p class="text-xs text-gray-500">
                    Panel de operaciones
                </p>
            </div>
        </div>
        @if ($modulos->visible('inventario'))
        <div class="flex items-center gap-2">
            <a href="{{ route('admin.inventarios.index') }}" class="inline-flex items-center gap-2 px-3 py-1.5 text-xs font-semibold text-blue-700 bg-blue-50 hover:bg-blue-100 rounded-lg border border-blue-200 transition">
                <i class="fa-solid fa-boxes-stacked"></i> Consultar Stock Actual
            </a>
        </div>
        @endif
    </div>

    <section aria-label="Resumen comercial" class="mb-8 grid grid-cols-1 gap-4 md:grid-cols-3 lg:grid-cols-5">
        @if ($modulos->visible('productos'))
        <x-wire-card class="bg-blue-50 border-blue-200">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold text-blue-600 uppercase">Productos</p>
                    <p class="text-2xl font-black text-blue-900">{{ $stats['productos'] }}</p>
                </div>
                <div class="p-3 bg-blue-500 rounded-full text-white">
                    <i class="fa-solid fa-box fa-xl"></i>
                </div>
            </div>
        </x-wire-card>
        @endif

        @if ($modulos->visible('categorias'))
        <x-wire-card class="bg-green-50 border-green-200">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold text-green-600 uppercase">Categorías</p>
                    <p class="text-2xl font-black text-green-900">{{ $stats['categorias'] }}</p>
                </div>
                <div class="p-3 bg-green-500 rounded-full text-white">
                    <i class="fa-solid fa-list fa-xl"></i>
                </div>
            </div>
        </x-wire-card>
        @endif

        @if ($modulos->visible('proveedores') && auth()->user()->can('consultar-compras'))
        <x-wire-card class="bg-purple-50 border-purple-200">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold text-purple-600 uppercase">Proveedores</p>
                    <p class="text-2xl font-black text-purple-900">{{ $stats['proveedores'] }}</p>
                </div>
                <div class="p-3 bg-purple-500 rounded-full text-white">
                    <i class="fa-solid fa-truck-field fa-xl"></i>
                </div>
            </div>
        </x-wire-card>
        @endif

        @if ($mostrarCompras)
        <x-wire-card class="bg-orange-50 border-orange-200">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold text-orange-600 uppercase">Compras netas del mes</p>
                    <p class="text-xl font-black text-orange-900">Bs. {{ number_format($stats['compras_total'], 2) }}</p>
                </div>
                <div class="p-2 bg-orange-500 rounded-full text-white">
                    <i class="fa-solid fa-money-bill-trend-up fa-lg"></i>
                </div>
            </div>
        </x-wire-card>
        @endif

        @if ($mostrarVentas)
        <x-wire-card class="bg-emerald-50 border-emerald-200">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold text-emerald-600 uppercase">Ventas netas del mes</p>
                    <p class="text-xl font-black text-emerald-900">Bs. {{ number_format($stats['ventas_total'], 2) }}</p>
                </div>
                <div class="p-2 bg-emerald-500 rounded-full text-white">
                    <i class="fa-solid fa-hand-holding-dollar fa-lg"></i>
                </div>
            </div>
        </x-wire-card>
        @endif
    </section>

    @include('admin.dashboard-operacion')

    @if ($puedeConsultarReposicion)
        <section class="mb-6 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-blue-200 bg-white p-4">
            <div>
                <h2 class="font-semibold text-slate-900">Reposición por almacén</h2>
                <p class="text-sm text-slate-600">{{ $totalRiesgos }} alertas de posible agotamiento antes de la reposición.</p>
            </div>
            <a class="ajustes-boton ajustes-boton--primario" href="{{ route('admin.reposicion.index') }}">Revisar sugerencias</a>
        </section>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
        <!-- AI Projection Chart -->
        @if ($mostrarPronostico)
        <div class="{{ $mostrarCompras ? 'lg:col-span-2' : 'lg:col-span-3' }}">
            <x-wire-card>
                <h2 class="text-base font-bold text-gray-800">Proyección de demanda</h2>
                <p class="mt-1 text-xs text-gray-600">Compara hasta cuatro productos. La selección inicial prioriza el riesgo de agotamiento y las ventas recientes.</p>
                @if ($ai_projections)
                    <form id="comparar-demanda" class="mt-4 flex flex-wrap items-end gap-2">
                        <label class="min-w-0 grow text-sm font-medium">Buscar producto
                            <input type="search" id="producto-busqueda" class="mt-1 block w-full rounded-lg border-gray-300 text-sm" placeholder="Nombre del producto">
                        </label>
                        <label class="min-w-0 grow text-sm font-medium">Producto para comparar
                            <select id="producto-selector" class="mt-1 block w-full rounded-lg border-gray-300 text-sm"></select>
                        </label>
                        <x-wire-button type="submit" blue label="Agregar" />
                        @if ($productosIniciales)
                            <button id="productos-sugeridos" type="button" class="px-2 py-2 text-sm font-semibold text-blue-800 underline">Selección sugerida</button>
                        @endif
                    </form>
                    <p id="comparacion-aviso" class="mt-2 text-sm text-gray-700" role="status"></p>
                    <div id="comparacion-contenido" hidden>
                        <p class="mb-2 text-xs text-gray-600">Un color por producto. Línea continua para ventas registradas y discontinua para el pronóstico.</p>
                        <div class="h-80"><canvas id="demandChart" aria-label="Comparación de ventas y demanda por producto" role="img"></canvas></div>
                        <div class="mt-4 overflow-x-auto">
                            <table class="w-full min-w-max text-left text-sm" aria-label="Unidades estimadas por producto y mes">
                                <thead class="border-b border-slate-200 bg-slate-50"><tr>
                                    <th scope="col" class="px-2 py-2">Producto</th>
                                    @foreach (array_slice($ai_projections[0]['labels'], -3) as $mes)
                                        <th scope="col" class="px-2 py-2 text-right">{{ $mes }}</th>
                                    @endforeach
                                    <th scope="col" class="px-2 py-2">Estado</th>
                                    <th scope="col" class="px-2 py-2"><span class="sr-only">Acción</span></th>
                                </tr></thead>
                                <tbody id="comparacion-filas" class="divide-y divide-slate-100"></tbody>
                            </table>
                            <template id="plantilla-quitar-comparacion">
                                <x-accion-icono icono="fa-xmark" etiqueta="Quitar de la comparación" />
                            </template>
                        </div>
                    </div>
                @else
                    <p class="mt-4 text-sm text-gray-600">Agrega productos para visualizar la demanda.</p>
                @endif
                <p id="modelo-info-text" class="mt-3 text-xs text-gray-600" aria-live="polite"></p>
                <p id="reposicion-texto" class="mt-3 text-sm text-gray-700" aria-live="polite"></p>
                @if ($modulos->visible('ordenes') && auth()->user()->can('registrar-compras'))
                    <a id="reposicion-orden" hidden class="mt-2 text-sm font-semibold text-blue-800 underline" href="{{ route('admin.ordenes.index') }}">Preparar orden de compra</a>
                @endif
            </x-wire-card>
        </div>
        @endif

        <!-- Recent Purchases -->
        @if ($mostrarCompras)
        <div class="{{ $mostrarPronostico ? '' : 'lg:col-span-3' }}">
            <x-wire-card title="Compras Recientes">
                <div class="space-y-4">
                    @forelse($recent_purchases as $compra)
                        <div class="flex items-center justify-between p-3 bg-white rounded-lg border border-gray-100 shadow-sm">
                            <div>
                                <p class="text-sm font-bold text-gray-800">{{ $compra->Proveedores->nombre }}</p>
                                <p class="text-xs text-gray-500">{{ $compra->Almacenes->nombre }} | {{ $compra->serie }}-{{ $compra->correlativo }}</p>
                            </div>
                            <div class="text-right">
                                <p class="text-sm font-black text-blue-600">Bs. {{ number_format($compra->total, 2) }}</p>
                                <p class="text-[10px] text-gray-400 uppercase font-bold">{{ \Carbon\Carbon::parse($compra->fecha)->diffForHumans() }}</p>
                            </div>
                        </div>
                    @empty
                        <p class="text-center text-gray-500 italic py-4">No hay compras registradas en esta sede</p>
                    @endforelse
                </div>
                <x-slot name="footer">
                    <div class="flex justify-center">
                        <x-wire-button href="{{ route('admin.compras.index') }}" flat label="Ver todas las compras" />
                    </div>
                </x-slot>
            </x-wire-card>
        </div>
        @endif
    </div>

    @include('admin.dashboard-indicadores')
</x-admin-layout>
