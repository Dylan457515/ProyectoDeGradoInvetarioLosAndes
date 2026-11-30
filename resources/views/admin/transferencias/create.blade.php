<x-admin-layout 
tittle="Registrar Transferencia | Control"
:breadcrumbs="[
    [
        'name' => 'Dashboard',
        'href' => route('admin.dashboard'),
    ],
    [
        'name' => 'Transferencias',
        'href' => route('admin.transferencias.index'),
    ],
    [
        'name' => 'Nuevo Traslado',
    ]
]">

    @livewire('admin.transferencias.create-transferencia')

</x-admin-layout>
