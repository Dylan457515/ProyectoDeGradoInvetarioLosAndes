<x-admin-layout 
tittle="Ventas | Control"
:breadcrumbs="[
    [
        'name' => 'Inicio',
        'href' => route('admin.dashboard'),
    ],
    [
        'name' => 'Ventas',
    ]
]">

    <x-slot name="action">
        @can('registrar-ventas')
        <x-wire-button href="{{ route('admin.ventas.create') }}" blue >
            Nueva Venta
        </x-wire-button>
        @endcan
    </x-slot>

    <x-filtros-reporte :ruta="route('admin.ventas.index')" :exportar="route('admin.reportes.indice', 'ventas')"
        :filtros="$filtros" :alcance="['almacen' => $almacen]" :total="$total" buscar="Serie, número o cliente" />
    @livewire('admin.datatables.venta-table', ['filtros' => $filtros])

</x-admin-layout>
