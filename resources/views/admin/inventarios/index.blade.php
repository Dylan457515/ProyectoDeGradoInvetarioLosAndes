<x-admin-layout 
tittle="Stock Actual | Control"
:breadcrumbs="[
    [
        'name' => 'Inicio',
        'href' => route('admin.dashboard'),
    ],
    [
        'name' => 'Inventario Actual',
    ]
]">

    @livewire('admin.inventarios.stock-report')

</x-admin-layout>
