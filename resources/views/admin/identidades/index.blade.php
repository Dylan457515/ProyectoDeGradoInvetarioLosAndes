<x-admin-layout 
tittle="Identidades | Inventario"
:breadcrumbs="[
    [
        'name' => 'Inicio',
        'href' => route('admin.dashboard'),
    ],
    [
        'name' => 'Identidades',
    ]
]">

    <x-slot name="action">
        <x-wire-button href="{{ route('admin.identidades.create') }}" blue >
            Nuevo
        </x-wire-button>

    </x-slot>

@livewire('admin.datatables.identidad-table')

</x-admin-layout>
