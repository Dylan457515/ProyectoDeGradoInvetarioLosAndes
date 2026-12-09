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

    @can('gestionar-catalogos')
    <x-slot name="action">
        <x-wire-button href="{{ route('admin.categorias.create') }}" blue >
            Nuevo
        </x-wire-button>

    </x-slot>
    @endcan

@livewire('admin.datatables.categoria-table')

</x-admin-layout>