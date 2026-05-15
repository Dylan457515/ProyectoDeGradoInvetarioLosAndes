<x-admin-layout 
tittle="Categorías | Inventario"
:breadcrumbs="[
    [
        'name' => 'Dashboard',
        'href' => route('admin.dashboard'),
    ],
    [
        'name' => 'Categorías',
        'href' => route('admin.categorias.index'),
    ],
    [
        'name' => 'Nuevo',
    ]
]">

    <x-wire-card>

        <form action="{{ route('admin.categorias.store') }}" method="POST" class="space-y-4">
            @csrf
            <x-wire-input label="Nombre" name="nombre" placeholder="Nombre de la categoría" value="{{ old('nombre') }}"/>
            
            <x-wire-textarea label="Descripción" name="descripcion" placeholder="Descripción de la categoría" value="{{ old('descripcion') }}">

            </x-wire-textarea>

            <div class="flex justify-end">
                <x-button type="submit">
                    Crear
                </x-button>
            </div>

        </form>

    </x-wire-card>



</x-admin-layout>