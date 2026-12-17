<div class="flex space-x-2">
    <a aria-label="Editar categoría" href="{{ route('admin.categorias.edit', $categoria) }}" class="text-blue-500 hover:text-blue-700">
        <i class="fa-solid fa-pen-to-square"></i>
    </a>

    <x-archivo-catalogo catalogo="categorias" :registro="$categoria" />
</div>
