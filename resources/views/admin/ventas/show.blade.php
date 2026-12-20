<x-admin-layout 
tittle="Detalle de Venta | Control"
:breadcrumbs="[
    [
        'name' => 'Inicio',
        'href' => route('admin.dashboard'),
    ],
    [
        'name' => 'Ventas',
        'href' => route('admin.ventas.index'),
    ],
    [
        'name' => 'Detalle',
    ]
]">

    <x-slot name="action"><x-enlace-auditoria documento="ventas" :registro="$venta->id" /></x-slot>
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="md:col-span-2">
            <x-wire-card title="Información de la Venta">
                <div class="grid grid-cols-2 gap-4 mb-4">
                    <div>
                        <p class="text-xs text-gray-500 uppercase font-bold">Cliente</p>
                        <p class="text-sm">{{ $venta->cliente->nombre }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-gray-500 uppercase font-bold">Almacén de Salida</p>
                        <p class="text-sm">{{ $venta->Almacenes->nombre }}</p>
                    </div>
                </div>

                <div class="grid grid-cols-3 gap-4 mb-4">
                    <div>
                        <p class="text-xs text-gray-500 uppercase font-bold">Comprobante</p>
                        <p class="text-sm">{{ $venta->tipo_comprobante == 1 ? 'Factura' : 'Boleta' }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-gray-500 uppercase font-bold">Serie-Número</p>
                        <p class="text-sm">{{ $venta->serie }}-{{ $venta->correlativo }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-gray-500 uppercase font-bold">Fecha</p>
                        <p class="text-sm">{{ \Carbon\Carbon::parse($venta->fecha)->format('d/m/Y') }}</p>
                    </div>
                </div>

                @if($venta->observacion)
                <div class="mb-4">
                    <p class="text-xs text-gray-500 uppercase font-bold">Observación</p>
                    <p class="text-sm italic text-gray-600">{{ $venta->observacion }}</p>
                </div>
                @endif
            </x-wire-card>

            <div class="mt-6">
                <x-wire-card title="Detalle de Productos">
                    <div class="overflow-x-auto w-full">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead>
                                <tr>
                                    <th class="text-left text-xs font-bold text-gray-500 uppercase pb-2">Producto</th>
                                    <th class="text-center text-xs font-bold text-gray-500 uppercase pb-2">Cant.</th>
                                    <th class="text-right text-xs font-bold text-gray-500 uppercase pb-2">Precio</th>
                                    <th class="text-right text-xs font-bold text-gray-500 uppercase pb-2">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @foreach($venta->detalles as $detalle)
                                <tr>
                                    <td class="py-3 text-sm">{{ $detalle->producto->nombre }}</td>
                                    <td class="py-3 text-sm text-center">{{ $detalle->cantidad }}</td>
                                    <td class="py-3 text-sm text-right">Bs. {{ number_format($detalle->precio, 2) }}</td>
                                    <td class="py-3 text-sm text-right font-bold">Bs. {{ number_format($detalle->subtotal, 2) }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="3" class="pt-4 text-right font-bold uppercase text-gray-600">Total</td>
                                    <td class="pt-4 text-right font-extrabold text-green-600 text-lg">
                                        Bs. {{ number_format($venta->total, 2) }}
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </x-wire-card>
            </div>
        </div>

        <div>
            <x-wire-card title="Acciones">
                <div class="space-y-3">
                    @if (app(\App\Services\Modulos::class)->visible('reportes'))
                    <a href="{{ route('admin.ventas.ticket', $venta->id) }}" target="_blank"
                        class="w-full inline-flex items-center justify-center gap-2 px-4 py-2 text-xs font-bold text-white bg-blue-600 hover:bg-blue-700 rounded-lg shadow-sm transition">
                        <i class="fa-solid fa-receipt"></i> Comprobante térmico
                    </a>
                    @endif
                    <x-exportar-reportes :ruta="route('admin.reportes.venta', $venta)" />
                    @if (app(\App\Services\Modulos::class)->visible('reversiones') && auth()->user()->can('registrar-ventas') && auth()->user()->puedeOperarAlmacen($venta->almacen_id))
                        <x-wire-button class="w-full" href="{{ route('admin.reversiones.show', ['tipo' => 'ventas', 'id' => $venta->id]) }}" label="Devoluciones y anulaciones" />
                    @endif
                    <x-wire-button class="w-full" href="{{ route('admin.ventas.index') }}" label="Volver al Listado" />
                </div>
            </x-wire-card>
        </div>
    </div>

    <x-lotes-despachados :despachos="$despachos" />
</x-admin-layout>
