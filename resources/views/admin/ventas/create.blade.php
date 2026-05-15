<x-admin-layout 
tittle="Nueva Venta | Control"
:breadcrumbs="[
    [
        'name' => 'Dashboard',
        'href' => route('admin.dashboard'),
    ],
    [
        'name' => 'Ventas',
        'href' => route('admin.ventas.index'),
    ],
    [
        'name' => 'Nueva',
    ]
]">

    @livewire('admin.ventas.create-venta')

</x-admin-layout>
