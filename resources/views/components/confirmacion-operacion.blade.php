<dialog class="confirmacion-contrasena" data-confirmacion-operacion
    aria-labelledby="confirmar-operacion-titulo" aria-describedby="confirmar-operacion-detalle">
    <div class="border-b border-slate-200 bg-slate-50 p-5 sm:p-6">
        <x-marca-confirmacion class="mb-4" />
        <h2 id="confirmar-operacion-titulo" class="text-xl font-semibold tracking-tight">Confirmar acción</h2>
        <p id="confirmar-operacion-detalle" class="mt-2 text-sm leading-relaxed text-slate-600"></p>
    </div>
    <form method="dialog" class="flex flex-wrap justify-end gap-2 p-5 sm:p-6">
        <button type="submit" value="cancelar" class="ajustes-boton" autofocus>Cancelar</button>
        <button type="submit" value="confirmar" class="ajustes-boton ajustes-boton--riesgo">Confirmar</button>
    </form>
</dialog>
