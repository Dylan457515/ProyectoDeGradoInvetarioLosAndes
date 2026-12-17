<div>
    <x-wire-card title="Registrar Nueva Compra">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
            <x-wire-native-select label="Comprobante" wire:model="tipo_comprobante">
                <option value="1">Factura</option>
                <option value="2">Boleta</option>
            </x-wire-native-select>

            <x-wire-input id="compra-serie" label="Serie interna" :value="$serieCompra" readonly class="bg-slate-50" />

            <div>
                <x-wire-input id="compra-correlativo" label="Correlativo" value="Automático" readonly class="bg-slate-50"
                    title="Se asigna al guardar la compra" />
                <x-input-error for="correlativo" class="mt-1" />
            </div>

            <x-wire-input label="Fecha" wire:model="fecha" type="date" />
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
            <x-wire-native-select label="Proveedor" wire:model="proveedor_id">
                <option value="">Seleccione un proveedor</option>
                @foreach($proveedores as $prov)
                    <option value="{{ $prov->id }}">{{ $prov->nombre }}</option>
                @endforeach
            </x-wire-native-select>

            <x-wire-native-select label="Almacén de Destino" wire:model="almacen_id">
                <option value="">Seleccione almacén</option>
                @foreach($almacenes as $alm)
                    <option value="{{ $alm->id }}">{{ $alm->nombre }}</option>
                @endforeach
            </x-wire-native-select>

            <x-wire-input label="Referencia del proveedor (opcional)" wire:model="referencia_proveedor"
                placeholder="Número de su factura o boleta" maxlength="64" />
        </div>

        <x-input-error for="items" class="mb-3" />
        <div class="bg-gray-50 p-4 rounded-lg mb-6 border border-gray-200">
            <h3 class="font-bold mb-4 text-gray-700">Agregar Productos</h3>
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end" x-data>
                <div class="md:col-span-2">
                    <x-wire-native-select label="Producto" wire:model="producto_id"
                        x-on:change="$wire.precio = $event.target.selectedOptions[0]?.dataset.precio ?? ''">
                        <option value="">Seleccione producto</option>
                        @foreach($productos as $prod)
                            <option value="{{ $prod->id }}" data-precio="{{ $prod->precio }}">{{ $prod->nombre }} (SKU: {{ $prod->sku }})</option>
                        @endforeach
                    </x-wire-native-select>
                </div>
                <x-wire-input label="Cantidad" wire:model="cantidad" type="number" />
                <x-wire-input label="Precio Costo" wire:model="precio" type="number" step="0.01" />
                <div class="md:col-span-4 flex justify-end mt-2">
                    <x-wire-button wire:click="addItem" blue label="Añadir a la lista" />
                </div>
            </div>
        </div>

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
                            <td colspan="5" class="px-4 py-8 text-center text-gray-500 italic">No hay productos agregados</td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr class="bg-gray-50">
                        <td colspan="3" class="px-4 py-2 text-right font-bold uppercase">Total Compra</td>
                        <td class="px-4 py-2 text-right font-bold text-lg text-blue-600">
                            Bs. {{ number_format($total, 2) }}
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
            <x-wire-button href="{{ route('admin.compras.index') }}" label="Cancelar" />
            <x-wire-button wire:click="save" blue spinner="save" label="Finalizar Compra" />
        </div>
    </x-wire-card>
</div>
