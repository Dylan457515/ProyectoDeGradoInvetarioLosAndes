<x-admin-layout 
tittle="Nuevo Almacén | Inventario"
:breadcrumbs="[
    [
        'name' => 'Dashboard',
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

            <div class="mb-4 grid grid-cols-2 gap-4">
                <x-wire-input name="nombre" label="Nombre del Almacén" placeholder="Ej: Senkata" value="{{ old('nombre') }}" required />
                <x-wire-input name="ubicacion" label="Ubicación" placeholder="Dirección del almacén" value="{{ old('ubicacion') }}" />
            </div>

            <div class="flex justify-end">
                <x-wire-button type="submit" blue>Guardar Almacén</x-wire-button>
            </div>
        </form>
    </x-wire-card>

</x-admin-layout>
