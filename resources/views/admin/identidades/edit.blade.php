<x-admin-layout 
tittle="Editar Identidad | Inventario"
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
        'name' => 'Editar',
    ]
]">

    <x-wire-card>
        <form action="{{ route('admin.identidades.update', $identidade) }}" method="POST">
            @csrf
            @method('PUT')

            <div class="mb-4">
                <x-wire-input name="nombre" label="Nombre de la Identidad" placeholder="Ej: CI, NIT" value="{{ old('nombre', $identidade->nombre) }}" required />
            </div>

            <div class="flex justify-end">
                <x-wire-button type="submit" blue>Actualizar</x-wire-button>
            </div>
        </form>
    </x-wire-card>

</x-admin-layout>
