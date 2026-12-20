<div class="flex items-center gap-1">
    <x-accion-icono icono="fa-pen-to-square" etiqueta="Editar proveedor" :href="route('admin.proveedores.edit', $proveedore)" />

    <x-archivo-catalogo catalogo="proveedores" :registro="$proveedore" />
</div>
