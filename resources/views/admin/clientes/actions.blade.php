<div class="flex space-x-2">
    <a aria-label="Editar cliente" href="{{ route('admin.clientes.edit', $cliente) }}" class="text-blue-500 hover:text-blue-700">
        <i class="fa-solid fa-pen-to-square"></i>
    </a>

    <x-archivo-catalogo catalogo="clientes" :registro="$cliente" />
</div>
