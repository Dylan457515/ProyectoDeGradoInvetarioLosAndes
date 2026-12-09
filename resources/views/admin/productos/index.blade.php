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

    @can('gestionar-catalogos')
    <x-slot name="action">
        <x-wire-button href="{{ route('admin.productos.create') }}" blue >
            Nuevo
        </x-wire-button>

    </x-slot>
    @endcan

@livewire('admin.datatables.producto-table')

</x-admin-layout>
