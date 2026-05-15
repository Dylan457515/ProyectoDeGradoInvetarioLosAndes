<x-admin-layout 
tittle="Stock Actual | Control"
:breadcrumbs="[
    [
        'name' => 'Dashboard',
        'href' => route('admin.dashboard'),
    ],
    [
        'name' => 'Inventario Actual',
    ]
]">

    @livewire('admin.inventarios.stock-report')

</x-admin-layout>
