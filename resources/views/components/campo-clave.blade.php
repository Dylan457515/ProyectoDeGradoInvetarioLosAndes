@props(['id'])

<div class="mt-1 flex items-start gap-2">
    <x-input :id="$id" type="password" {{ $attributes->class('block min-w-0 flex-1') }} />
    <button type="button" data-mostrar-clave aria-controls="{{ $id }}" class="ajustes-boton shrink-0">Mostrar</button>
</div>
