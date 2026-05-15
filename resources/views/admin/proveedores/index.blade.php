<x-admin-layout 
tittle="Proveedores | Inventario"
:breadcrumbs="[
    [
        'name' => 'Dashboard',
        'href' => route('admin.dashboard'),
    ],
    [
        'name' => 'Proveedores',
    ]
]">

    <x-slot name="action">
        <x-wire-button href="{{ route('admin.proveedores.create') }}" blue >
            Nuevo
        </x-wire-button>

    </x-slot>

@livewire('admin.datatables.proveedor-table')

@push('js')
    <script>
        document.addEventListener('livewire:initialized', () => {
            const bindDeleteEvents = () => {
                const forms = document.querySelectorAll('.delete-form');
                forms.forEach(form => {
                    if (form.dataset.bound) return;
                    form.dataset.bound = true;
                    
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
            };

            bindDeleteEvents();
            Livewire.hook('morph.updated', () => {
                bindDeleteEvents();
            });
        });
    </script>
@endpush

</x-admin-layout>
