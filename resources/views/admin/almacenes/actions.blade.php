<div class="flex space-x-2">
    <a aria-label="Editar almacén" href="{{ route('admin.almacenes.edit', $almacen) }}" class="text-blue-500 hover:text-blue-700">
        <i class="fa-solid fa-pen-to-square"></i>
    </a>

    <x-archivo-catalogo catalogo="almacenes" :registro="$almacen" />
</div>
