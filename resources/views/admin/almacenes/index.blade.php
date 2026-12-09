<x-admin-layout 
tittle="Almacenes | Inventario"
:breadcrumbs="[
    [
        'name' => 'Inicio',
        'href' => route('admin.dashboard'),
    ],
    [
        'name' => 'Almacenes',
    ]
]">

    @can('gestionar-catalogos')
    <x-slot name="action">
        <x-wire-button href="{{ route('admin.almacenes.create') }}" blue >
            Nuevo
        </x-wire-button>

    </x-slot>
    @endcan

@livewire('admin.datatables.almacen-table')

</x-admin-layout>
