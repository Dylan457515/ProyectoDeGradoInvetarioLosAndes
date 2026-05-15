<x-admin-layout 
tittle="Identidades | Inventario"
:breadcrumbs="[
    [
        'name' => 'Dashboard',
        'href' => route('admin.dashboard'),
    ],
    [
        'name' => 'Identidades',
    ]
]">

    <x-slot name="action">
        <x-wire-button href="{{ route('admin.identidades.create') }}" blue >
            Nuevo
        </x-wire-button>

    </x-slot>

@livewire('admin.datatables.identidad-table')

@push('js')
    <script>
        document.addEventListener('livewire:initialized', () => {
            const bindDeleteEvents = () => {
                const forms = document.querySelectorAll('.delete-form');
                forms.forEach(form => {
                    // Prevent multiple bindings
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
