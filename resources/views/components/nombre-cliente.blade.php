@props(['value' => null])

<div>
    <label for="nombre-cliente" class="block text-sm font-medium text-gray-700">Nombre Completo</label>
    <x-input id="nombre-cliente" name="nombre" type="text" :value="$value" required maxlength="255"
        autocomplete="name" :pattern="\App\Rules\NombrePersona::PATRON" :title="\App\Rules\NombrePersona::MENSAJE"
        class="mt-1 block w-full" />
    <x-input-error for="nombre" class="mt-2" />
</div>
