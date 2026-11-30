<div class="flex space-x-2">
    <a aria-label="Editar producto" href="{{ route('admin.productos.edit', $producto) }}" class="text-blue-500 hover:text-blue-700">
        <i class="fa-solid fa-pen-to-square"></i>
    </a>

    <form action="{{ route('admin.productos.destroy', $producto) }}" method="POST" class="inline-block" data-confirmar-operacion="¿Eliminar este producto?">
        @csrf
        @method('DELETE')
        <button type="submit" aria-label="Eliminar producto" class="text-red-500 hover:text-red-700">
            <i class="fa-solid fa-trash-can"></i>
        </button>
    </form>
</div>
