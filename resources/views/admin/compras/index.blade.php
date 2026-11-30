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

    <div class="mb-4 rounded-xl border border-slate-200 bg-white p-4">
        <x-validation-errors class="mb-2" />
        <x-exportar-reportes :ruta="route('admin.reportes.indice', 'compras')" :periodo="true" />
    </div>
    @livewire('admin.datatables.compra-table')

</x-admin-layout>
