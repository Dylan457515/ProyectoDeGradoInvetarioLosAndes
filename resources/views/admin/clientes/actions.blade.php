<div class="flex items-center gap-1">
    <x-accion-icono icono="fa-pen-to-square" etiqueta="Editar cliente" :href="route('admin.clientes.edit', $cliente)" />

    <x-archivo-catalogo catalogo="clientes" :registro="$cliente" />
</div>
