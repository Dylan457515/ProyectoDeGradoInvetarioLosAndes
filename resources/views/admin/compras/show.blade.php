<x-admin-layout 
tittle="Detalle de Compra | Inventario"
:breadcrumbs="[
    [
        'name' => 'Inicio',
        'href' => route('admin.dashboard'),
    ],
    [
        'name' => 'Compras',
        'href' => route('admin.compras.index'),
    ],
    [
        'name' => 'Detalle',
    ]
]">
    <x-slot name="action">
        <div class="flex flex-wrap gap-2">
            <x-enlace-auditoria documento="compras" :registro="$compra->id" />
            <x-exportar-reportes :ruta="route('admin.reportes.compra', $compra)" />
        </div>
    </x-slot>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="md:col-span-2">
            <x-wire-card title="Información de la Compra">
                <div class="grid grid-cols-2 gap-4 mb-4">
                    <div>
                        <p class="text-xs text-gray-500 uppercase font-bold">Proveedor</p>
                        <p class="text-sm">{{ $compra->Proveedores->nombre }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-gray-500 uppercase font-bold">Almacén</p>
                        <p class="text-sm">{{ $compra->Almacenes->nombre }}</p>
                    </div>
                </div>

                <div class="grid grid-cols-3 gap-4 mb-4">
                    <div>
                        <p class="text-xs text-gray-500 uppercase font-bold">Comprobante</p>
                        <p class="text-sm">{{ $compra->tipo_comprobante == 1 ? 'Factura' : 'Boleta' }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-gray-500 uppercase font-bold">{{ $compra->solicitud_uuid ? 'Número interno' : 'Serie-Número' }}</p>
                        <p class="text-sm">{{ $compra->serie }}-{{ $compra->correlativo }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-gray-500 uppercase font-bold">Fecha</p>
                        <p class="text-sm">{{ \Carbon\Carbon::parse($compra->fecha)->format('d/m/Y') }}</p>
                    </div>
                </div>

                @if($compra->referencia_proveedor)
                    <div class="mb-4">
                        <p class="text-xs text-gray-500 uppercase font-bold">Referencia del proveedor</p>
                        <p class="text-sm">{{ $compra->referencia_proveedor }}</p>
                    </div>
                @endif

                @if($compra->observacion)
                <div class="mb-4">
                    <p class="text-xs text-gray-500 uppercase font-bold">Observación</p>
                    <p class="text-sm italic text-gray-600">{{ $compra->observacion }}</p>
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
                                @foreach($compra->detalles as $detalle)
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
                                    <td class="pt-4 text-right font-extrabold text-blue-600 text-lg">
                                        Bs. {{ number_format($compra->total, 2) }}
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
                    @if (auth()->user()->can('registrar-compras') && auth()->user()->puedeOperarAlmacen($compra->almacen_id))
                        @if (app(\App\Services\Modulos::class)->visible('reversiones'))
                            <x-wire-button class="w-full" href="{{ route('admin.reversiones.show', ['tipo' => 'compras', 'id' => $compra->id]) }}" label="Devoluciones y anulaciones" />
                        @endif
                        @if ($compra->orden_compra_id && app(\App\Services\Modulos::class)->visible('ordenes'))
                            <x-wire-button class="w-full" href="{{ route('admin.ordenes.show', $compra->orden_compra_id) }}" label="Ver orden de compra" />
                        @endif
                    @endif
                    <x-wire-button class="w-full" href="{{ route('admin.compras.index') }}" label="Volver al Listado" />
                </div>
            </x-wire-card>
        </div>
    </div>

</x-admin-layout>
