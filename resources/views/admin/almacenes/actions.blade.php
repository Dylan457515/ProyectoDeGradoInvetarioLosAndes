<div class="flex items-center gap-1">
    <x-accion-icono icono="fa-pen-to-square" etiqueta="Editar almacén" :href="route('admin.almacenes.edit', $almacen)" />

    <x-archivo-catalogo catalogo="almacenes" :registro="$almacen" />
</div>
