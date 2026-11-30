<x-admin-layout 
tittle="Proveedores | Inventario"
:breadcrumbs="[
    [
        'name' => 'Inicio',
        'href' => route('admin.dashboard'),
    ],
    [
        'name' => 'Proveedores',
    ]
]">

    <x-slot name="action">
        <x-wire-button href="{{ route('admin.proveedores.create') }}" blue >
            Nuevo
        </x-wire-button>

    </x-slot>

@livewire('admin.datatables.proveedor-table')

</x-admin-layout>
