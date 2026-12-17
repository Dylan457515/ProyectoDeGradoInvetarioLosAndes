<div class="flex space-x-2">
    <a aria-label="Editar identidad" href="{{ route('admin.identidades.edit', $identidade) }}" class="text-blue-500 hover:text-blue-700">
        <i class="fa-solid fa-pen-to-square"></i>
    </a>

    <x-archivo-catalogo catalogo="identidades" :registro="$identidade" />
</div>
