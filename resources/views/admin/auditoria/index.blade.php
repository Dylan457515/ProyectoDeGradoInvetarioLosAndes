<x-admin-layout 
tittle="Auditoría Dual | Control"
:breadcrumbs="[
    [
        'name' => 'Dashboard',
        'href' => route('admin.dashboard'),
    ],
    [
        'name' => 'Auditoría Dual',
    ]
]">

    @livewire('admin.auditoria.auditoria-index')

</x-admin-layout>
