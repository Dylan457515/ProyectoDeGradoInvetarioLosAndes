@props(['almacen' => null])
@php
    $latitud = old('latitud', $almacen?->latitud);
    $longitud = old('longitud', $almacen?->longitud);
@endphp

<section class="mb-5 space-y-2" data-ubicacion-almacen>
    <x-wire-input id="almacen-direccion" name="ubicacion" label="Dirección o referencia" maxlength="255"
        placeholder="Av. o zona y una referencia de la entrada" :value="old('ubicacion', $almacen?->ubicacion)" />
    <input type="hidden" name="latitud" value="{{ $latitud }}">
    <input type="hidden" name="longitud" value="{{ $longitud }}">
    <x-input-error for="latitud" />
    <x-input-error for="longitud" />

    <details class="rounded-lg border border-slate-200"
        data-buscar="{{ route('admin.almacenes.ubicacion.buscar', absolute: false) }}"
        data-direccion="{{ route('admin.almacenes.ubicacion.direccion', absolute: false) }}"
        data-teselas="{{ config('services.mapa.teselas') }}">
        <summary class="cursor-pointer px-4 py-3 text-sm font-semibold text-slate-800">
            Elegir ubicación en el mapa
            <span data-punto-guardado class="ml-2 font-normal text-emerald-700" @if ($latitud === null || $longitud === null) hidden @endif>
                Punto confirmado
            </span>
        </summary>

        <div class="space-y-3 border-t border-slate-200 p-3 sm:p-4">
            <label for="almacen-buscar-lugar" class="block text-sm font-medium text-slate-800">Buscar un lugar en Bolivia</label>
            <div class="flex gap-2">
                <input id="almacen-buscar-lugar" type="search" maxlength="150" autocomplete="off"
                    placeholder="Ej. Plaza Murillo, La Paz" class="min-w-0 flex-1 rounded-lg border-slate-300 text-sm">
                <button type="button" data-buscar-lugar class="ajustes-boton ajustes-boton--primario">Buscar</button>
            </div>
            <ul data-resultados class="space-y-1"></ul>
            <div data-mapa class="relative isolate h-72 rounded-lg bg-slate-100 sm:h-80"
                role="region" aria-label="Mapa de ubicación del almacén"></div>
            <p data-estado role="status" class="text-sm text-slate-600">Toca el mapa o arrastra el marcador hasta la entrada.</p>
            <div class="flex flex-wrap gap-2">
                <button type="button" data-confirmar-punto class="ajustes-boton ajustes-boton--primario disabled:opacity-50" disabled>Confirmar punto</button>
                <button type="button" data-marcar-centro class="ajustes-boton">Marcar centro del mapa</button>
                <x-accion-icono icono="fa-xmark" etiqueta="Quitar punto del mapa" class="h-10 border border-slate-300"
                    data-quitar-punto :hidden="$latitud === null || $longitud === null" />
            </div>
        </div>
    </details>
</section>
