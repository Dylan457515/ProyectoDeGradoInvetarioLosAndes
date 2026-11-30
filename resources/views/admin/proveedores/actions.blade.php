<div class="flex space-x-2">
    <a aria-label="Editar proveedor" href="{{ route('admin.proveedores.edit', $proveedore) }}" class="text-blue-500 hover:text-blue-700">
        <i class="fa-solid fa-pen-to-square"></i>
    </a>

    <form action="{{ route('admin.proveedores.destroy', $proveedore) }}" method="POST" class="inline-block" data-confirmar-operacion="¿Eliminar este proveedor?">
        @csrf
        @method('DELETE')
        <button type="submit" aria-label="Eliminar proveedor" class="text-red-500 hover:text-red-700">
            <i class="fa-solid fa-trash-can"></i>
        </button>
    </form>
</div>
