@props([
    'id', 'titulo', 'descripcion', 'modelo', 'accion', 'cancelar', 'evento', 'boton',
    'campo' => 'password', 'error' => 'password', 'peligro' => false,
])

<x-modal :id="$id" wire:model.live="{{ $modelo }}" max-width="md" centrado :etiqueta="$id.'-titulo'">
    <div class="border-b border-slate-200 bg-slate-50 p-5 sm:p-6">
        <x-marca-confirmacion class="mb-4" />
        <h2 id="{{ $id }}-titulo" class="text-xl font-semibold tracking-tight text-slate-900">{{ $titulo }}</h2>
        <p class="mt-2 text-sm leading-relaxed text-slate-600">{{ $descripcion }}</p>
    </div>

    <form wire:submit="{{ $accion }}" class="p-5 sm:p-6" x-data="{ visible: false }"
        x-on:{{ $evento }}.window="visible = false; setTimeout(() => $refs.password.focus(), 250)">
        <label for="{{ $id }}-password" class="block text-sm font-semibold">{{ __('Password') }}</label>
        <div class="mt-2 flex gap-2">
            <x-input id="{{ $id }}-password" type="password" x-bind:type="visible ? 'text' : 'password'"
                class="min-w-0 flex-1 rounded-lg" autocomplete="current-password" required x-ref="password"
                wire:model="{{ $campo }}" />
            <button type="button" class="ajustes-boton" aria-controls="{{ $id }}-password"
                x-on:click="visible = !visible" x-text="visible ? 'Ocultar' : 'Mostrar'">Mostrar</button>
        </div>
        <x-input-error :for="$error" class="mt-2" />

        <div class="mt-6 flex flex-wrap justify-end gap-2">
            <button type="button" class="ajustes-boton" wire:click="{{ $cancelar }}" wire:loading.attr="disabled">
                {{ __('Cancel') }}
            </button>
            <button type="submit" @class(['ajustes-boton', 'ajustes-boton--primario' => !$peligro, 'ajustes-boton--riesgo' => $peligro])
                dusk="confirm-password-button" wire:loading.attr="disabled">
                {{ $boton }}
            </button>
        </div>
    </form>
</x-modal>
