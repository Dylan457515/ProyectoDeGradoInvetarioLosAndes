<x-admin-layout 
tittle="Compras | Inventario"
:breadcrumbs="[
    [
        'name' => 'Inicio',
        'href' => route('admin.dashboard'),
    ],
    [
        'name' => 'Compras',
    ]
]">

    <x-slot name="action">
        @can('registrar-compras')
        <x-wire-button href="{{ route('admin.compras.create') }}" blue >
            Nueva Compra
        </x-wire-button>
        @endcan
    </x-slot>

    <x-filtros-reporte :ruta="route('admin.compras.index')" :exportar="route('admin.reportes.indice', 'compras')"
        :filtros="$filtros" :alcance="['almacen' => $almacen]" :total="$total" buscar="Serie, número, proveedor o almacén" />
    @livewire('admin.datatables.compra-table', ['filtros' => $filtros])

</x-admin-layout>
