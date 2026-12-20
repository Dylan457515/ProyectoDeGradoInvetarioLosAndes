<div class="flex items-center gap-1">
    <x-accion-icono icono="fa-pen-to-square" etiqueta="Editar identidad" :href="route('admin.identidades.edit', $identidade)" />

    <x-archivo-catalogo catalogo="identidades" :registro="$identidade" />
</div>
