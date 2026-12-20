<div x-data>
    <x-wire-card title="Registrar Nueva Venta">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
            <x-wire-native-select label="Comprobante" wire:model="tipo_comprobante">
                <option value="1">Factura</option>
                <option value="2">Boleta</option>
            </x-wire-native-select>

            <x-wire-input id="venta-serie" label="Serie" :value="$serieVenta" readonly class="bg-slate-50" />

            <div>
                <x-wire-input id="venta-correlativo" label="Correlativo" value="Automático" readonly class="bg-slate-50"
                    title="Se asigna al finalizar la venta" />
                <x-input-error for="correlativo" class="mt-1" />
                <x-input-error for="solicitud" class="mt-1" />
            </div>

            <x-wire-input label="Fecha" wire:model="fecha" type="date" />
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
            <x-wire-native-select label="Cliente" wire:model="cliente_id">
                <option value="">Seleccione un cliente</option>
                @foreach($clientes as $cli)
                    <option value="{{ $cli->id }}">{{ $cli->nombre }}</option>
                @endforeach
            </x-wire-native-select>

            <x-wire-native-select label="Almacén de Salida" wire:model.live="almacen_id">
                <option value="">Seleccione almacén</option>
                @foreach($almacenes as $alm)
                    <option value="{{ $alm->id }}">{{ $alm->nombre }}</option>
                @endforeach
            </x-wire-native-select>
        </div>

        <div class="bg-blue-50 p-4 rounded-lg mb-6 border border-blue-200">
            <h3 class="font-bold mb-4 text-blue-800">Seleccionar Productos</h3>
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
                <div class="md:col-span-2">
                    <x-wire-native-select label="Producto" wire:model.live="producto_id">
                        <option value="">Seleccione producto</option>
                        @foreach($productos as $prod)
                            <option value="{{ $prod->id }}">{{ $prod->nombre }}</option>
                        @endforeach
                    </x-wire-native-select>
                    @if($producto_id && $almacen_id)
                        <p class="text-xs mt-1 font-bold {{ $stock_disponible > 0 ? 'text-green-600' : 'text-red-600' }}">
                            Stock disponible: {{ $stock_disponible }} unidades
                        </p>
                        <p role="alert" x-cloak x-show="Number($wire.cantidad) > $wire.stock_disponible"
                            class="mt-1 font-semibold text-red-700">Stock insuficiente para esa cantidad.</p>
                    @endif
                </div>
                <x-wire-input label="Cantidad" wire:model="cantidad" type="number" min="1" />
                @if ($puedeModificarPrecio)
                    <x-wire-input label="Precio unitario" wire:model="precio" type="number" min="0" step="0.01" />
                @else
                    <div class="text-sm">
                        <p class="font-medium text-slate-800">Precio de catálogo</p>
                        <p data-precio-catalogo class="mt-1 rounded-lg border border-slate-200 bg-white px-3 py-2 font-semibold text-slate-800">
                            {{ $precio !== null ? 'Bs. '.number_format($precio, 2) : 'Selecciona un producto' }}
                        </p>
                        <x-input-error for="precio" class="mt-1" />
                    </div>
                @endif
                <x-lote-manual :lotes="$lotesManuales" />
                <div class="md:col-span-4 flex justify-end mt-2">
                    <x-wire-button wire:click="addItem" blue label="Añadir a la venta"
                        x-bind:disabled="!$wire.producto_id || !$wire.almacen_id || Number($wire.cantidad) < 1 || Number($wire.cantidad) > $wire.stock_disponible" />
                </div>
            </div>
        </div>

        <x-input-error for="items" class="mb-3" />
        <div class="overflow-x-auto mb-6">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-100">
                    <tr>
                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Producto</th>
                        <th class="px-4 py-2 text-center text-xs font-medium text-gray-500 uppercase">Cant.</th>
                        <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase">Precio</th>
                        <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase">Subtotal</th>
                        <th class="px-4 py-2"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @forelse($items as $index => $item)
                        <tr>
                            <td class="px-4 py-2 text-sm">{{ $item['nombre'] }}</td>
                            <td class="px-4 py-2 text-sm text-center">{{ $item['cantidad'] }}</td>
                            <td class="px-4 py-2 text-sm text-right">{{ number_format($item['precio'], 2) }}</td>
                            <td class="px-4 py-2 text-sm text-right font-bold">{{ number_format($item['subtotal'], 2) }}</td>
                            <td class="px-4 py-2 text-right">
                                <button wire:click="removeItem({{ $index }})" class="text-red-600 hover:text-red-900">
                                    <i class="fa-solid fa-trash"></i>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-8 text-center text-gray-500 italic">No hay productos en la venta</td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr class="bg-gray-50">
                        <td colspan="3" class="px-4 py-2 text-right font-bold uppercase">Total Venta</td>
                        <td class="px-4 py-2 text-right font-bold text-lg text-green-600">
                            {{ number_format($total, 2) }}
                        </td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <div class="mb-6">
            <x-wire-textarea label="Observaciones" wire:model="observacion" placeholder="Opcional..." />
        </div>

        <div class="flex justify-end gap-2">
            <x-wire-button href="{{ route('admin.ventas.index') }}" label="Cancelar" />
            <x-wire-button wire:click="save" :disabled="!$items" blue spinner="save" label="Finalizar Venta" />
        </div>
    </x-wire-card>
</div>
