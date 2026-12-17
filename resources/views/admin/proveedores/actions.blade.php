<div class="flex space-x-2">
    <a aria-label="Editar proveedor" href="{{ route('admin.proveedores.edit', $proveedore) }}" class="text-blue-500 hover:text-blue-700">
        <i class="fa-solid fa-pen-to-square"></i>
    </a>

    <x-archivo-catalogo catalogo="proveedores" :registro="$proveedore" />
</div>
