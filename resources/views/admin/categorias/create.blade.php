<x-admin-layout 
tittle="Categorías | Inventario"
:breadcrumbs="[
    [
        'name' => 'Inicio',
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
            <x-wire-native-select name="categoria_padre_id" label="Categoría superior">
                <option value="">Categoría principal</option>
                @foreach($padres as $padre)
                    <option value="{{ $padre->id }}" @selected(old('categoria_padre_id') == $padre->id)>{{ $padre->nombre }}</option>
                @endforeach
            </x-wire-native-select>

            
            <x-wire-textarea label="Descripción" name="descripcion" placeholder="Descripción de la categoría" value="{{ old('descripcion') }}">

            </x-wire-textarea>

            <div class="flex justify-end">
                <x-button type="submit" class="panel-boton-primario">
                    Crear
                </x-button>
            </div>

        </form>

    </x-wire-card>



</x-admin-layout>
