<x-admin-layout 
tittle="Editar Producto | Inventario"
:breadcrumbs="[
    [
        'name' => 'Inicio',
        'href' => route('admin.dashboard'),
    ],
    [
        'name' => 'Productos',
        'href' => route('admin.productos.index'),
    ],
    [
        'name' => 'Editar',
    ]
]">

    <x-wire-card>
        <form action="{{ route('admin.productos.update', $producto) }}" method="POST">
            @csrf
            @method('PUT')

            <div class="mb-4">
                <x-wire-input name="nombre" label="Nombre del Producto" placeholder="Ingrese el nombre" value="{{ old('nombre', $producto->nombre) }}" required />
            </div>

            <div class="mb-4 grid grid-cols-2 gap-4">
                <x-wire-input name="sku" label="SKU" placeholder="Código interno" value="{{ old('sku', $producto->sku) }}" />
                <x-wire-input type="number" min="0" name="stock_minimo" label="Stock mínimo" value="{{ old('stock_minimo', $producto->stock_minimo) }}" required />
                <x-wire-input name="codigo_barras" label="Código de Barras" placeholder="Escanear o ingresar" value="{{ old('codigo_barras', $producto->codigo_barras) }}" />
            </div>

            <div class="mb-4 grid grid-cols-2 gap-4">
                <x-wire-input name="precio" label="Precio de Venta (Bs.)" type="number" step="0.01" placeholder="0.00" value="{{ old('precio', $producto->precio) }}" required />
                
                <x-wire-native-select label="Categoría" name="categoria_id" required>
                    <option value="">Seleccione una categoría</option>
                    @foreach($categorias as $categoria)
                        <option value="{{ $categoria->id }}" {{ old('categoria_id', $producto->categoria_id) == $categoria->id ? 'selected' : '' }}>
                            {{ $categoria->nombre }}
                        </option>
                    @endforeach
                </x-wire-native-select>
            </div>

            <div class="mb-4">
                <x-wire-textarea name="descripcion" label="Descripción" placeholder="Opcional...">{{ old('descripcion', $producto->descripcion) }}</x-wire-textarea>
            </div>

            <div class="flex justify-end">
                <x-wire-button type="submit" blue>Actualizar Producto</x-wire-button>
            </div>
        </form>
    </x-wire-card>

</x-admin-layout>
