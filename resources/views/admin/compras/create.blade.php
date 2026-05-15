<x-admin-layout 
tittle="Registrar Compra | Inventario"
:breadcrumbs="[
    [
        'name' => 'Dashboard',
        'href' => route('admin.dashboard'),
    ],
    [
        'name' => 'Compras',
        'href' => route('admin.compras.index'),
    ],
    [
        'name' => 'Nueva',
    ]
]">

    @livewire('admin.compras.create-compra')

</x-admin-layout>
