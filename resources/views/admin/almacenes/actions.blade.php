<div class="flex space-x-2">
    <a aria-label="Editar almacén" href="{{ route('admin.almacenes.edit', $almacen) }}" class="text-blue-500 hover:text-blue-700">
        <i class="fa-solid fa-pen-to-square"></i>
    </a>

    <form action="{{ route('admin.almacenes.destroy', $almacen) }}" method="POST" class="inline-block" data-confirmar-operacion="¿Eliminar este almacén?">
        @csrf
        @method('DELETE')
        <button type="submit" aria-label="Eliminar almacén" class="text-red-500 hover:text-red-700">
            <i class="fa-solid fa-trash-can"></i>
        </button>
    </form>
</div>
