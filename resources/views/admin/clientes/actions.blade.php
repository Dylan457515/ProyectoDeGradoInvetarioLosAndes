<div class="flex space-x-2">
    <a aria-label="Editar cliente" href="{{ route('admin.clientes.edit', $cliente) }}" class="text-blue-500 hover:text-blue-700">
        <i class="fa-solid fa-pen-to-square"></i>
    </a>

    <form action="{{ route('admin.clientes.destroy', $cliente) }}" method="POST" class="inline-block" data-confirmar-operacion="¿Eliminar este cliente?">
        @csrf
        @method('DELETE')
        <button type="submit" aria-label="Eliminar cliente" class="text-red-500 hover:text-red-700">
            <i class="fa-solid fa-trash-can"></i>
        </button>
    </form>
</div>
