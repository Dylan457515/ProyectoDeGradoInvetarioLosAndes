@php
    use App\Services\ConsultaAuditoria;
    use App\Services\HistorialAuditoria;
@endphp

<div class="space-y-5" wire:poll.5s.visible="refrescar">
    <section class="space-y-4 rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5" aria-labelledby="auditoria-titulo">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                @if ($historial)
                    <a href="{{ route('admin.auditoria.index') }}" class="text-sm font-medium text-blue-800 hover:underline">Volver a la bitácora</a>
                @endif
                <h1 id="auditoria-titulo" class="mt-1 text-xl font-semibold text-slate-900">{{ $historial['titulo'] ?? 'Bitácora de auditoría' }}</h1>
                <p class="mt-1 text-sm text-slate-600">{{ $historial ? 'Historial del comprobante y sus movimientos relacionados.' : 'Consulta cambios, operaciones y eventos de acceso.' }} Hora de Bolivia (UTC−4).</p>
            </div>
            <span class="rounded-lg bg-slate-100 px-3 py-2 text-sm font-semibold text-slate-700">{{ number_format($registros->total(), 0, ',', '.') }} {{ $registros->total() === 1 ? 'evento' : 'eventos' }}</span>
        </div>

        @if ($sinConexion)
            <p role="alert" class="rounded-lg bg-amber-50 p-3 text-sm text-amber-900">La base de auditoría está temporalmente inaccesible. Los cambios nuevos quedan en espera de sincronización.</p>
        @endif
        @error('formato')
            <p role="alert" class="rounded-lg bg-amber-50 p-3 text-sm text-amber-900">{{ $message }}</p>
        @enderror

        <div class="flex flex-wrap items-center gap-2" aria-label="Eventos destacados">
            @foreach (ConsultaAuditoria::ALERTAS as $valor => $texto)
                <button type="button" wire:click="$set('tipo_evento', '{{ $tipo_evento === $valor ? '' : $valor }}')"
                    aria-pressed="{{ $tipo_evento === $valor ? 'true' : 'false' }}"
                    @class(['ajustes-boton', 'ajustes-boton--primario' => $tipo_evento === $valor])>{{ $texto }}</button>
            @endforeach
        </div>
        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <label class="block min-w-0 text-sm font-medium text-slate-800">Buscar
                <input type="search" wire:model.live.debounce.350ms="search" maxlength="100" placeholder="Usuario, IP o módulo"
                    class="mt-1 block w-full min-w-0 rounded-lg border-slate-300 text-sm">
            </label>
            <label class="block min-w-0 text-sm font-medium text-slate-800">Usuario
                <input type="search" wire:model.live.debounce.350ms="usuario" maxlength="100" placeholder="Nombre, correo o ID"
                    class="mt-1 block w-full min-w-0 rounded-lg border-slate-300 text-sm">
            </label>
            <label class="block min-w-0 text-sm font-medium text-slate-800">Sucursal
                <select wire:model.live="sucursal_id" class="mt-1 block w-full min-w-0 rounded-lg border-slate-300 text-sm">
                    <option value="">Todas las sedes permitidas</option>
                    @foreach ($sucursales as $sucursal)
                        <option value="{{ $sucursal->id }}">{{ $sucursal->nombre }}</option>
                    @endforeach
                </select>
            </label>
            <label class="block min-w-0 text-sm font-medium text-slate-800">Comprobante
                <input wire:model.live.debounce.500ms="comprobante" maxlength="50" placeholder="Ej. SIM-V-123"
                    class="mt-1 block w-full min-w-0 rounded-lg border-slate-300 text-sm">
            </label>
            <label class="block min-w-0 text-sm font-medium text-slate-800">Desde
                <input type="date" wire:model.live="desde" class="mt-1 block w-full min-w-0 rounded-lg border-slate-300 text-sm">
            </label>
            <label class="block min-w-0 text-sm font-medium text-slate-800">Hasta
                <input type="date" wire:model.live="hasta" class="mt-1 block w-full min-w-0 rounded-lg border-slate-300 text-sm">
            </label>
            <label class="block min-w-0 text-sm font-medium text-slate-800">Evento
                <select wire:model.live="tipo_evento" class="mt-1 block w-full min-w-0 rounded-lg border-slate-300 text-sm">
                    <option value="">Todos los eventos</option>
                    @foreach (ConsultaAuditoria::ALERTAS + ConsultaAuditoria::EVENTOS as $valor => $texto)
                        <option value="{{ $valor }}">{{ $texto }}</option>
                    @endforeach
                </select>
            </label>
            <label class="block min-w-0 text-sm font-medium text-slate-800">Módulo
                <select wire:model.live="modulo" class="mt-1 block w-full min-w-0 rounded-lg border-slate-300 text-sm">
                    <option value="">Todos los módulos</option>
                    @foreach (ConsultaAuditoria::MODULOS as $valor => $texto)
                        <option value="{{ $valor }}">{{ $texto }}</option>
                    @endforeach
                </select>
            </label>
        </div>
        @if ($erroresFiltros->isNotEmpty())
            <ul role="alert" class="list-inside list-disc rounded-lg bg-amber-50 p-3 text-sm text-amber-900">
                @foreach ($erroresFiltros->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endif
        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-3">
            <button type="button" wire:click="limpiar" class="ajustes-boton">Limpiar filtros</button>
            @if (!$sinConexion && $erroresFiltros->isEmpty())
                <form data-confirmacion-sensible method="post" action="{{ route('admin.auditoria.exportar') }}" class="flex flex-wrap gap-2">
                    @csrf
                    @foreach ($filtros as $campo => $valor)
                        @if (filled($valor))
                            <input type="hidden" name="{{ $campo }}" value="{{ $valor }}">
                        @endif
                    @endforeach
                    @if ($historial)
                        <input type="hidden" name="documento" value="{{ $historial['tipo'] }}">
                        <input type="hidden" name="registro" value="{{ $historial['id'] }}">
                    @endif
                    <button type="submit" name="formato" value="pdf" wire:loading.attr="disabled" class="ajustes-boton">PDF</button>
                    <button type="submit" name="formato" value="xlsx" wire:loading.attr="disabled" class="ajustes-boton">Excel</button>
                    <button type="submit" name="formato" value="imprimir" formtarget="_blank" wire:loading.attr="disabled" class="ajustes-boton">Imprimir</button>
                </form>
            @endif
        </div>
    </section>

    <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm" aria-label="Eventos">
        <div class="relative overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200 bg-slate-50 text-slate-700">
                    <tr>
                        @foreach (['Fecha y hora', 'Usuario', 'Sucursal', 'Evento', 'Módulo / Registro', 'IP', 'Acciones'] as $columna)
                            <th scope="col" class="px-4 py-3 font-semibold">{{ $columna }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($registros as $evento)
                        @php($etiqueta = ConsultaAuditoria::etiquetaEvento($evento))
                        <tr wire:key="evento-{{ $evento->id }}" class="hover:bg-slate-50">
                            <td class="whitespace-nowrap px-4 py-3">
                                <time datetime="{{ $evento->created_at->toAtomString() }}">{{ $evento->created_at->copy()->setTimezone(ConsultaAuditoria::ZONA)->format('d/m/Y H:i:s') }}</time>
                            </td>
                            <td class="px-4 py-3 font-medium">{{ $evento->user?->name ?? ($evento->user_id ? 'Usuario #'.$evento->user_id : 'Sistema') }}</td>
                            <td class="px-4 py-3">{{ $evento->almacen?->nombre ?? ($evento->almacen_id ? 'Almacén #'.$evento->almacen_id : 'Global') }}</td>
                            <td class="px-4 py-3">
                                @php($destacado = in_array($etiqueta, ['Anulación', 'Cambio de permisos o acceso', 'Ajuste de inventario', 'Bloqueo de acceso', 'Intentos fallidos repetidos'], true) || in_array($evento->modulo_afectado, ['tokens_api', 'credenciales_integraciones'], true))
                                <span @class(['inline-block rounded-md px-2 py-1 text-xs font-semibold', 'bg-amber-100 text-amber-900' => $destacado, 'bg-slate-100 text-slate-800' => !$destacado])>{{ $etiqueta }}</span>
                            </td>
                            <td class="px-4 py-3">
                                {{ ConsultaAuditoria::MODULOS[$evento->modulo_afectado] ?? ConsultaAuditoria::etiqueta($evento->modulo_afectado) }}
                                @if ($evento->id_registro_afectado)
                                    <span class="block text-xs text-slate-600">#{{ $evento->id_registro_afectado }}</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 font-mono text-xs text-slate-600">{{ $evento->direccion_ip ?? '—' }}</td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap gap-x-3 gap-y-1">
                                    <button type="button" wire:click="verDetalle({{ $evento->id }})"
                                        class="whitespace-nowrap font-semibold text-blue-800 hover:underline">Ver cambios</button>
                                    @if (!$historial && $evento->id_registro_afectado && isset(HistorialAuditoria::DOCUMENTOS[$evento->modulo_afectado]))
                                        <a href="{{ route('admin.auditoria.historial', [$evento->modulo_afectado, $evento->id_registro_afectado]) }}"
                                            class="font-semibold text-blue-800 hover:underline">Historial</a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-8 text-center text-slate-600">
                            {{ $sinConexion ? 'Consulta no disponible.' : 'No hay eventos para los filtros seleccionados.' }}
                        </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($registros->hasPages())
            <div class="border-t border-slate-100 p-4">{{ $registros->links() }}</div>
        @endif
    </section>

    <x-modal id="auditoria-detalle" wire:model.live="mostrarModal" :maxWidth="'2xl'" centrado etiqueta="auditoria-detalle-titulo">
        @if ($detalle)
            <div class="border-b border-slate-200 bg-slate-50 p-5">
                <h2 id="auditoria-detalle-titulo" class="text-lg font-semibold text-slate-900">Cambios del evento #{{ $detalle->id }}</h2>
                <p class="mt-1 text-sm text-slate-600">
                    {{ ConsultaAuditoria::etiquetaEvento($detalle) }} · {{ ConsultaAuditoria::MODULOS[$detalle->modulo_afectado] ?? ConsultaAuditoria::etiqueta($detalle->modulo_afectado) }}
                </p>
            </div>
            <div class="space-y-4 p-5">
                <dl class="grid gap-3 rounded-lg bg-slate-50 p-3 text-sm sm:grid-cols-2">
                    <div><dt class="text-slate-600">Fecha en Bolivia</dt><dd class="font-medium">{{ $detalle->created_at->copy()->setTimezone(ConsultaAuditoria::ZONA)->format('d/m/Y H:i:s') }}</dd></div>
                    <div><dt class="text-slate-600">Usuario</dt><dd class="font-medium">{{ $detalle->user?->name ?? ($detalle->user_id ? 'Usuario #'.$detalle->user_id : 'Sistema') }}</dd></div>
                    <div><dt class="text-slate-600">Sucursal</dt><dd class="font-medium">{{ $detalle->almacen?->nombre ?? ($detalle->almacen_id ? 'Almacén #'.$detalle->almacen_id : 'Global') }}</dd></div>
                    <div><dt class="text-slate-600">Origen</dt><dd class="font-medium">{{ ConsultaAuditoria::etiqueta($detalle->origen) }}{{ $detalle->direccion_ip ? ' · '.$detalle->direccion_ip : '' }}</dd></div>
                    @if ($detalle->tipo_evento === 'login')
                        <div class="sm:col-span-2">
                            <dt class="text-slate-600">Dispositivo</dt>
                            <dd class="font-medium">{{ \App\Services\DispositivoAcceso::resumen($detalle->agente_usuario) }}</dd>
                        </div>
                    @endif
                </dl>
                @if ($cambios)
                    <div class="relative overflow-x-auto rounded-lg border border-slate-200">
                        <table class="w-full table-fixed text-left text-sm">
                            <thead class="bg-slate-50 text-slate-700">
                                <tr><th scope="col" class="p-3">Campo</th><th scope="col" class="p-3">Antes</th><th scope="col" class="p-3">Después</th></tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($cambios as [$campo, $antes, $despues])
                                    <tr>
                                        <th scope="row" class="break-words p-3 align-top font-semibold">{{ $campo }}</th>
                                        <td class="break-words bg-rose-50/60 p-3 align-top text-slate-800">{{ $antes }}</td>
                                        <td class="break-words bg-emerald-50/60 p-3 align-top text-slate-800">{{ $despues }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <p class="text-sm text-slate-600">Este evento no tiene cambios de campos visibles.</p>
                @endif
            </div>
            <div class="flex justify-end border-t border-slate-200 px-5 py-3">
                <button type="button" wire:click="cerrarModal" class="ajustes-boton">Cerrar</button>
            </div>
        @endif
    </x-modal>
</div>

