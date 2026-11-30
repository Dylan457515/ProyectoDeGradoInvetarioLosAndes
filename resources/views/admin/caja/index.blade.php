<x-admin-layout 
tittle="Arqueo y Control de Caja | Control"
:breadcrumbs="[
    [
        'name' => 'Dashboard',
        'href' => route('admin.dashboard'),
    ],
    [
        'name' => 'Arqueos y Caja',
    ]
]">

    @livewire('admin.caja.turnos-caja-index')

</x-admin-layout>
