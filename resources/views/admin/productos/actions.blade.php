<div class="flex items-center gap-1">
    <x-accion-icono icono="fa-pen-to-square" etiqueta="Editar producto" :href="route('admin.productos.edit', $producto)" />

    <x-archivo-catalogo catalogo="productos" :registro="$producto" />
</div>
