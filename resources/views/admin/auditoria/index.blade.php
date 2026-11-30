<x-admin-layout 
tittle="Auditoría | Control"
:breadcrumbs="[
    [
        'name' => 'Inicio',
        'href' => route('admin.dashboard'),
    ],
    [
        'name' => 'Auditoría',
    ]
]">

    @livewire('admin.auditoria.auditoria-index', ['historial' => $historial ?? null])

</x-admin-layout>
