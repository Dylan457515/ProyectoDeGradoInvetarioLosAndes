@props(['value' => null, 'label' => 'Celular'])

<div>
    <label for="telefono-contacto" class="block text-sm font-medium text-gray-700">{{ $label }}</label>
    <x-input id="telefono-contacto" name="telefono" type="tel" :value="$value" maxlength="255"
        autocomplete="tel" :pattern="\App\Rules\TelefonoContacto::PATRON" :title="\App\Rules\TelefonoContacto::MENSAJE"
        class="mt-1 block w-full" />
    <x-input-error for="telefono" class="mt-2" />
</div>
