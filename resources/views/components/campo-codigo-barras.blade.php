@props(['value' => null])

<div data-campo-codigo-barras class="col-span-2">
    <x-wire-input name="codigo_barras" label="Código de barras" placeholder="Escanea o ingresa el código" :value="$value" />
    <button type="button" data-abrir-escaner hidden class="mt-2 rounded-md border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
        Escanear con cámara
    </button>
    <p data-estado-codigo class="mt-2 text-sm text-gray-700" role="status" hidden></p>

    <dialog data-escaner aria-labelledby="titulo-escaner-codigo" class="m-auto w-11/12 max-w-md rounded-lg p-5 shadow-xl backdrop:bg-black/50">
        <h2 id="titulo-escaner-codigo" class="text-lg font-semibold">Escanear código de barras</h2>
        <p data-estado-escaner class="mt-2 text-sm text-gray-700" role="status"></p>
        <video data-vista-camara muted playsinline hidden aria-label="Vista de la cámara" class="mt-3 aspect-video w-full rounded-md bg-black object-contain"></video>

        <div data-resultado-escaner hidden class="mt-3 rounded-md bg-gray-100 p-3">
            <span class="block text-sm text-gray-700">Código leído</span>
            <output data-codigo-leido class="block break-all font-mono text-lg font-semibold"></output>
        </div>

        <div class="mt-4 flex flex-wrap justify-end gap-2">
            <button type="button" data-cerrar-escaner class="rounded-md border border-gray-300 px-3 py-2 text-sm">Cancelar</button>
            <button type="button" data-repetir-escaneo hidden class="rounded-md border border-gray-300 px-3 py-2 text-sm">Volver a escanear</button>
            <button type="button" data-usar-codigo hidden class="rounded-md bg-blue-700 px-3 py-2 text-sm font-medium text-white hover:bg-blue-800">Usar este código</button>
        </div>
    </dialog>
</div>
