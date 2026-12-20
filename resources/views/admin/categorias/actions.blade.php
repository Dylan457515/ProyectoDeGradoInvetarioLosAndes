<div class="flex items-center gap-1">
    <x-accion-icono icono="fa-pen-to-square" etiqueta="Editar categoría" :href="route('admin.categorias.edit', $categoria)" />

    <x-archivo-catalogo catalogo="categorias" :registro="$categoria" />
</div>
