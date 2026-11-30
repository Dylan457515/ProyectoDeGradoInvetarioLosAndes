<x-admin-layout 
tittle="Categorías | Inventario"
:breadcrumbs="[
    [
        'name' => 'Inicio',
        'href' => route('admin.dashboard'),
    ],
    [
        'name' => 'Categorías',
    ]
]">

    <x-slot name="action">
        <x-wire-button href="{{ route('admin.categorias.create') }}" blue >
            Nuevo
        </x-wire-button>

    </x-slot>

@livewire('admin.datatables.categoria-table')

</x-admin-layout>