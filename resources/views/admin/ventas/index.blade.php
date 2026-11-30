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
        <x-wire-button href="{{ route('admin.ventas.create') }}" green >
            Nueva Venta
        </x-wire-button>
        @endcan
    </x-slot>

    <div class="mb-4 rounded-xl border border-slate-200 bg-white p-4">
        <x-validation-errors class="mb-2" />
        <x-exportar-reportes :ruta="route('admin.reportes.indice', 'ventas')" :periodo="true" />
    </div>
    @livewire('admin.datatables.venta-table')

</x-admin-layout>
