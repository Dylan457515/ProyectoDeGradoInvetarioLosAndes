<div class="flex space-x-2">
    <a aria-label="Editar producto" href="{{ route('admin.productos.edit', $producto) }}" class="text-blue-500 hover:text-blue-700">
        <i class="fa-solid fa-pen-to-square"></i>
    </a>

    <x-archivo-catalogo catalogo="productos" :registro="$producto" />
</div>
