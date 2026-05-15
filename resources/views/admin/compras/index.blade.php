<x-admin-layout 
tittle="Compras | Inventario"
:breadcrumbs="[
    [
        'name' => 'Dashboard',
        'href' => route('admin.dashboard'),
    ],
    [
        'name' => 'Compras',
    ]
]">

    <x-slot name="action">
        <x-wire-button href="{{ route('admin.compras.create') }}" blue >
            Nueva Compra
        </x-wire-button>
    </x-slot>

    @livewire('admin.datatables.compra-table')

</x-admin-layout>
