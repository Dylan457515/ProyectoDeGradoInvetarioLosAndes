<div class="flex space-x-2">
    <a aria-label="Editar categoría" href="{{ route('admin.categorias.edit', $categoria) }}" class="text-blue-500 hover:text-blue-700">
        <i class="fa-solid fa-pen-to-square"></i>
    </a>

    <form action="{{ route('admin.categorias.destroy', $categoria) }}" method="POST" class="inline-block" data-confirmar-operacion="¿Eliminar esta categoría?">
        @csrf
        @method('DELETE')
        <button type="submit" aria-label="Eliminar categoría" class="text-red-500 hover:text-red-700">
            <i class="fa-solid fa-trash-can"></i>
        </button>
    </form>
</div>
