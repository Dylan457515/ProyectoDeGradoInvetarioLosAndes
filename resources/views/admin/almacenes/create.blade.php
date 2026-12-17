<x-admin-layout 
tittle="Nuevo Almacén | Inventario"
:breadcrumbs="[
    [
        'name' => 'Inicio',
        'href' => route('admin.dashboard'),
    ],
    [
        'name' => 'Almacenes',
        'href' => route('admin.almacenes.index'),
    ],
    [
        'name' => 'Nuevo',
    ]
]">

    <x-wire-card>
        <form action="{{ route('admin.almacenes.store') }}" method="POST">
            @csrf

            <div class="mb-4">
                <x-wire-input name="nombre" label="Nombre del Almacén" placeholder="Ej: Senkata" value="{{ old('nombre') }}" required />
            </div>

            <x-ubicacion-almacen />

            <div class="flex justify-end">
                <x-wire-button type="submit" blue>Guardar Almacén</x-wire-button>
            </div>
        </form>
    </x-wire-card>

</x-admin-layout>
