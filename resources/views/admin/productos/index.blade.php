<x-admin-layout 
tittle="Productos | Inventario"
:breadcrumbs="[
    [
        'name' => 'Inicio',
        'href' => route('admin.dashboard'),
    ],
    [
        'name' => 'Productos',
    ]
]">

    <x-slot name="action">
        <x-wire-button href="{{ route('admin.productos.create') }}" blue >
            Nuevo
        </x-wire-button>

    </x-slot>

@livewire('admin.datatables.producto-table')

</x-admin-layout>
