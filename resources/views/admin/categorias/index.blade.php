<x-admin-layout 
tittle="Categorías | Inventario"
:breadcrumbs="[
    [
        'name' => 'Dashboard',
        'href' => route('admin.dashboard'),
    ],
    [
        'name' => 'Categorías',
    ]
]">

    <x-slot name="action">
        <x-wire-button href="{{ route('admin.categorias.create') }}" blue >
            Nuevo
        </x-wire-button>

    </x-slot>

@livewire('admin.datatables.categoria-table')

@push('js')
    <script>
        form = document.querySelectorAll('.delete-form');

        form.forEach(form => {
            form.addEventListener('submit', function(e) {
                e.preventDefault();

                Swal.fire({
                    title: '¿Estás seguro?',
                    text: "¡No podrás revertir esto!",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#3085d6',
                    cancelButtonColor: '#d33',
                    confirmButtonText: 'Sí, eliminarlo!',
                    cancelButtonText: 'Cancelar'
                }).then((result) => {
                    if (result.isConfirmed) {
                        this.submit();
                    }
                });
            });
        });
    </script>
@endpush

</x-admin-layout>