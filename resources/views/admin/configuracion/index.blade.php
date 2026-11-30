<x-admin-layout 
tittle="Parámetros Zero-Code | Control"
:breadcrumbs="[
    [
        'name' => 'Dashboard',
        'href' => route('admin.dashboard'),
    ],
    [
        'name' => 'Ajustes y Parámetros Zero-Code',
    ]
]">

    @livewire('admin.configuracion.configuracion-index')

</x-admin-layout>
