<x-admin-layout tittle="Detalle de orden de compra" :breadcrumbs="[['name' => 'Órdenes de compra', 'href' => route('admin.ordenes.index')], ['name' => $orden->serie.'-'.$orden->correlativo]]">
    <x-slot name="action"><x-enlace-auditoria documento="ordenes_compras" :registro="$orden->id" /></x-slot>
    @php($abierta = in_array($orden->estado, ['emitida', 'parcial'], true))
    <div class="space-y-5">
        @include('admin.operaciones.avisos')
        <x-wire-card :title="$orden->serie.'-'.$orden->correlativo.' · '.$orden->Proveedores?->nombre">
            <p class="mb-3 text-sm"><strong>{{ ucfirst(str_replace('_', ' ', $orden->estado)) }}</strong> · {{ $almacen?->nombre ?? 'Sede sin registrar' }} · Bs. {{ number_format($orden->total, 2) }}</p>
            @if ($orden->observacion)<p class="mb-3 text-sm">{{ $orden->observacion }}</p>@endif
            <form method="post" action="{{ route('admin.ordenes.recibir', $orden) }}" class="space-y-4">
                @csrf
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-slate-100"><tr><th class="p-2">Producto</th><th class="p-2">Solicitada</th><th class="p-2">Recibida</th><th class="p-2">Pendiente</th>@if ($abierta)<th class="p-2">Recibir ahora</th>@endif</tr></thead>
                        <tbody class="divide-y divide-slate-200">
                            @foreach ($lineas as $linea)
                                @php($saldo = $linea->cantidad - $linea->recibida)
                                <tr>
                                    <td class="p-2">{{ $linea->nombre }} · {{ $linea->sku }}</td><td class="p-2">{{ $linea->cantidad }}</td><td class="p-2">{{ $linea->recibida }}</td><td class="p-2">{{ $saldo }}</td>
                                    @if ($abierta)
                                        <td class="p-2">
                                            @if ($saldo > 0)
                                                <input aria-label="Cantidad para {{ $linea->nombre }}" type="number" min="0" max="{{ $saldo }}" name="lineas[{{ $linea->id }}]" value="{{ old('lineas.'.$linea->id) }}" class="w-24 rounded-md border-gray-300">
                                            @endif
                                        </td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if ($abierta)
                    <input type="hidden" name="solicitud" value="{{ $solicitudRecepcion }}">
                    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
                        <x-wire-native-select name="tipo_comprobante" label="Comprobante">
                            <option value="1">Factura</option><option value="2" @selected(old('tipo_comprobante') == 2)>Boleta</option>
                        </x-wire-native-select>
                        <x-wire-input id="recepcion-serie" label="Serie interna" :value="$serieCompra" readonly class="bg-slate-50" />
                        <x-wire-input id="recepcion-correlativo" label="Correlativo" value="Automático" readonly class="bg-slate-50"
                            title="Se asigna al registrar la recepción" />
                        <x-wire-input name="fecha" label="Fecha" type="date" :value="old('fecha', now()->toDateString())" required />
                        <x-wire-input name="referencia_proveedor" label="Referencia del proveedor (opcional)"
                            placeholder="Número de su factura o boleta" :value="old('referencia_proveedor')" maxlength="64" />
                    </div>
                    <button class="rounded-lg bg-blue-800 px-4 py-2 text-sm font-semibold text-white">Registrar recepción</button>
                @endif
            </form>
            @if ($abierta)
                <form data-confirmar-operacion="¿Cancelar esta orden de compra? Ya no se podrán registrar recepciones para esta orden." method="post" action="{{ route('admin.ordenes.cancelar', $orden) }}" class="mt-4">
                    @csrf
                    <button class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-semibold">Cancelar cantidades pendientes</button>
                </form>
            @endif
        </x-wire-card>
        @if ($lineasAtrasadas > 0)
            <x-wire-card title="Seguimiento al proveedor">
                <p class="mb-3 text-sm text-slate-700">{{ $lineasAtrasadas }} {{ $lineasAtrasadas === 1 ? 'línea de la orden está' : 'líneas de la orden están' }} fuera del plazo previsto o estimado.</p>
                <form method="post" action="{{ route('admin.ordenes.seguimiento', $orden) }}">
                    @csrf
                    <button class="ajustes-boton ajustes-boton--primario">Generar borrador de seguimiento</button>
                </form>
            </x-wire-card>
        @endif
        @if ($borrador)
            <x-borrador-operativo id="texto-seguimiento-orden" titulo="Borrador para el proveedor" :borrador="$borrador" />
        @endif
        <x-wire-card title="Compras registradas">
            <ul class="divide-y divide-gray-200">
                @forelse ($compras as $compra)
                    <li class="py-2"><a class="font-semibold text-blue-800 underline" href="{{ route('admin.compras.show', $compra) }}">{{ $compra->serie }}-{{ $compra->correlativo }}</a> · Bs. {{ number_format($compra->total, 2) }}</li>
                @empty
                    <li class="py-2 text-gray-600">Aún no hay recepciones registradas.</li>
                @endforelse
            </ul>
        </x-wire-card>
    </div>
</x-admin-layout>
