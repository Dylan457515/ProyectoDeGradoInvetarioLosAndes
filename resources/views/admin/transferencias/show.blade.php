<x-admin-layout
    tittle="Detalle de transferencia | Control"
    :breadcrumbs="[
        ['name' => 'Inicio', 'href' => route('admin.dashboard')],
        ['name' => 'Transferencias', 'href' => route('admin.transferencias.index')],
        ['name' => 'Detalle'],
    ]">
    <x-slot name="action">
        <x-wire-button :href="route('admin.transferencias.index')" label="Volver al listado" />
    </x-slot>

    <div class="space-y-6">
        <x-wire-card title="Comprobante de transferencia">
            <dl class="grid gap-4 text-sm sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <dt class="font-semibold text-gray-500">Comprobante</dt>
                    <dd>{{ $transferencia->serie }}-{{ $transferencia->correlativo }}</dd>
                </div>
                <div>
                    <dt class="font-semibold text-gray-500">Fecha</dt>
                    <dd>{{ \Carbon\Carbon::parse($transferencia->fecha)->format('d/m/Y H:i') }}</dd>
                </div>
                <div>
                    <dt class="font-semibold text-gray-500">Almacén de origen</dt>
                    <dd>{{ $transferencia->AlmacenOrigen?->nombre ?? 'Almacén #'.$transferencia->almacen_origen_id }}</dd>
                </div>
                <div>
                    <dt class="font-semibold text-gray-500">Almacén de destino</dt>
                    <dd>{{ $transferencia->AlmacenDestino?->nombre ?? 'Almacén #'.$transferencia->almacen_destino_id }}</dd>
                </div>
                @if (filled($transferencia->observacion))
                    <div class="sm:col-span-2 lg:col-span-4">
                        <dt class="font-semibold text-gray-500">Observación</dt>
                        <dd>{{ $transferencia->observacion }}</dd>
                    </div>
                @endif
            </dl>
        </x-wire-card>

        <x-wire-card title="Productos transferidos">
            <div class="overflow-x-auto">
                <table class="w-full divide-y divide-gray-200 text-sm">
                    <thead class="text-gray-600">
                        <tr>
                            <th scope="col" class="px-3 py-2 text-left">Producto</th>
                            <th scope="col" class="px-3 py-2 text-right">Cantidad</th>
                            <th scope="col" class="px-3 py-2 text-right">Valor unitario</th>
                            <th scope="col" class="px-3 py-2 text-right">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($transferencia->detalles as $detalle)
                            <tr>
                                <td class="px-3 py-3">{{ $detalle->producto?->nombre ?? 'Producto #'.$detalle->producto_id }}</td>
                                <td class="px-3 py-3 text-right">{{ $detalle->cantidad }}</td>
                                <td class="whitespace-nowrap px-3 py-3 text-right">Bs. {{ number_format($detalle->precio, 2) }}</td>
                                <td class="whitespace-nowrap px-3 py-3 text-right">Bs. {{ number_format($detalle->subtotal, 2) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-3 py-3 text-gray-600">Sin productos registrados.</td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot class="font-semibold">
                        <tr>
                            <th scope="row" colspan="3" class="px-3 py-3 text-right">Total del comprobante</th>
                            <td class="whitespace-nowrap px-3 py-3 text-right">Bs. {{ number_format($transferencia->total, 2) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </x-wire-card>
    </div>
    <x-lotes-despachados :despachos="$despachos" />
</x-admin-layout>
