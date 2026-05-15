<x-admin-layout 
tittle="Nueva Identidad | Inventario"
:breadcrumbs="[
    [
        'name' => 'Dashboard',
        'href' => route('admin.dashboard'),
    ],
    [
        'name' => 'Identidades',
        'href' => route('admin.identidades.index'),
    ],
    [
        'name' => 'Nueva',
    ]
]">

    <x-wire-card>
        <form action="{{ route('admin.identidades.store') }}" method="POST">
            @csrf

            <div class="mb-4">
                <x-wire-input name="nombre" label="Nombre de la Identidad" placeholder="Ej: CI, NIT, Pasaporte" value="{{ old('nombre') }}" required />
            </div>

            <div class="flex justify-end">
                <x-wire-button type="submit" blue>Guardar</x-wire-button>
            </div>
        </form>
    </x-wire-card>

</x-admin-layout>
