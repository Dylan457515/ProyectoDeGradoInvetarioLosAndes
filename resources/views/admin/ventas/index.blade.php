<x-admin-layout 
tittle="Ventas | Control"
:breadcrumbs="[
    [
        'name' => 'Dashboard',
        'href' => route('admin.dashboard'),
    ],
    [
        'name' => 'Ventas',
    ]
]">

    <x-slot name="action">
        <x-wire-button href="{{ route('admin.ventas.create') }}" green >
            Nueva Venta
        </x-wire-button>
    </x-slot>

    @livewire('admin.datatables.venta-table')

</x-admin-layout>
