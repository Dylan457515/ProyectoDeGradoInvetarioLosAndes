<x-admin-layout 
tittle="Clientes | Control"
:breadcrumbs="[
    [
        'name' => 'Inicio',
        'href' => route('admin.dashboard'),
    ],
    [
        'name' => 'Clientes',
    ]
]">

    @can('gestionar-catalogos')
    <x-slot name="action">
        <x-wire-button href="{{ route('admin.clientes.create') }}" blue >
            Nuevo Cliente
        </x-wire-button>
    </x-slot>
    @endcan

    @livewire('admin.datatables.cliente-table')

</x-admin-layout>
