<div class="space-y-6">
    <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm flex items-center justify-between">
        <div class="flex items-center gap-3">
            <div class="p-2.5 bg-blue-50 text-blue-600 rounded-lg border border-blue-100">
                <i class="fa-solid fa-truck-ramp-box fa-lg"></i>
            </div>
            <div>
                <h2 class="text-base font-bold text-gray-800">Nueva Transferencia entre Sucursales</h2>
                <p class="text-xs text-gray-500">Mueva mercancía de forma controlada entre almacenes (ej. La Ceja y Senkata) con actualización automática de Kárdex.</p>
            </div>
        </div>
        <a href="{{ route('admin.transferencias.index') }}"
            class="px-3.5 py-2 text-xs font-bold text-gray-700 bg-gray-100 hover:bg-gray-200 rounded-lg transition">
            <i class="fa-solid fa-arrow-left"></i> Volver al Listado
        </a>
    </div>

    <!-- Formulario de Transferencia -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Cabecera -->
        <div class="lg:col-span-1 space-y-4">
            <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm space-y-4">
                <h3 class="text-xs font-bold text-gray-700 uppercase tracking-wider border-b border-gray-100 pb-2">
                    Datos del Traslado
                </h3>

                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Almacén de Origen (Salida)</label>
                    <select wire:model.live="almacen_origen_id"
                        class="w-full text-xs rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 py-2 px-3 bg-white text-gray-800 font-medium">
                        <option value="">Seleccione sede origen...</option>
                        @foreach($origenes as $alm)
                            <option value="{{ $alm->id }}">{{ $alm->nombre }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Almacén de Destino (Entrada)</label>
                    <select wire:model.live="almacen_destino_id"
                        class="w-full text-xs rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 py-2 px-3 bg-white text-gray-800 font-medium">
                        <option value="">Seleccione sede destino...</option>
                        @foreach($almacenes as $alm)
                            @if($alm->id != $almacen_origen_id)
                                <option value="{{ $alm->id }}">{{ $alm->nombre }}</option>
                            @endif
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">Serie</label>
                        <input type="text" wire:model="serie"
                            class="w-full text-xs rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 py-2 px-3 bg-gray-50 text-gray-800 font-bold" />
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">Correlativo</label>
                        <input type="number" wire:model="correlativo"
                            class="w-full text-xs rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 py-2 px-3 bg-gray-50 text-gray-800 font-bold" />
                        @error('correlativo')
                            <p class="mt-1 text-xs text-red-600" role="alert">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Fecha de Traslado</label>
                    <input type="date" wire:model="fecha"
                        class="w-full text-xs rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 py-2 px-3 bg-white text-gray-800" />
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Motivo / Observación</label>
                    <textarea wire:model="observacion" rows="2" placeholder="ej. Abastecimiento de tienda Senkata..."
                        class="w-full text-xs rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 py-2 px-3 bg-white text-gray-800"></textarea>
                </div>
            </div>
        </div>

        <!-- Selección de Productos y Detalle -->
        <div class="lg:col-span-2 space-y-4">
            <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm space-y-4">
                <h3 class="text-xs font-bold text-gray-700 uppercase tracking-wider border-b border-gray-100 pb-2">
                    Añadir Artículos a Transferir
                </h3>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-gray-700 mb-1">Producto</label>
                        <select wire:model.live="producto_id"
                            class="w-full text-xs rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 py-2 px-3 bg-white text-gray-800">
                            <option value="">Seleccione un producto...</option>
                            @foreach($productos as $prod)
                                <option value="{{ $prod->id }}">{{ $prod->codigo }} - {{ $prod->nombre }}</option>
                            @endforeach
                        </select>
                        @if($producto_id && $almacen_origen_id)
                            <span class="text-[10px] text-blue-600 font-semibold block mt-1">
                                Stock disponible en origen: {{ $stock_disponible }} unidades
                            </span>
                        @endif
                    </div>

                    <div>
                        <label for="cantidad-transferencia" class="block text-xs font-bold text-gray-700 mb-1">Cantidad a Transferir</label>
                        <fieldset class="flex gap-2" wire:loading.attr="disabled"
                            wire:target="almacen_origen_id, almacen_destino_id, producto_id, addItem">
                            <input id="cantidad-transferencia" type="number" min="1" wire:model="cantidad"
                                class="w-full text-xs rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 py-2 px-3 bg-white text-gray-800 font-bold" />
                            <button type="button" wire:click="addItem"
                                @disabled(!$almacen_origen_id || !$almacen_destino_id || !$producto_id)
                                aria-label="Añadir a la transferencia"
                                class="px-3 py-2 bg-blue-600 enabled:hover:bg-blue-700 disabled:opacity-50 text-white font-bold rounded-lg text-xs transition">
                                <i class="fa-solid fa-plus" aria-hidden="true"></i>
                            </button>
                        </fieldset>
                    </div>
                </div>

                <!-- Tabla de Ítems a Transferir -->
                <div class="overflow-x-auto border border-gray-100 rounded-lg">
                    <table class="w-full text-left text-xs text-gray-600">
                        <thead class="bg-gray-50 text-gray-700 uppercase font-bold text-[10px] border-b border-gray-200">
                            <tr>
                                <th class="py-2.5 px-3">Artículo</th>
                                <th class="py-2.5 px-3 text-center">Cantidad</th>
                                <th class="py-2.5 px-3 text-right">Valor Aprox.</th>
                                <th class="py-2.5 px-3 text-center">Acción</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 font-medium">
                            @forelse($items as $index => $item)
                                <tr class="hover:bg-gray-50">
                                    <td class="py-2.5 px-3 font-bold text-gray-800">{{ $item['nombre'] }}</td>
                                    <td class="py-2.5 px-3 text-center font-bold text-blue-600">{{ $item['cantidad'] }}</td>
                                    <td class="py-2.5 px-3 text-right font-mono">Bs. {{ number_format($item['subtotal'], 2) }}</td>
                                    <td class="py-2.5 px-3 text-center">
                                        <button wire:click="removeItem({{ $index }})" class="text-red-500 hover:text-red-700 text-xs">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="py-6 text-center text-gray-400 italic text-xs">
                                        No se han agregado productos a la orden de traslado.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="pt-3 border-t border-gray-100 flex items-center justify-between">
                    <div>
                        <span class="text-xs text-gray-500 font-semibold">Total Ítems: {{ count($items) }}</span>
                    </div>
                    <button type="button" wire:click="save"
                        class="inline-flex items-center gap-2 px-5 py-2 text-xs font-bold text-white bg-blue-600 hover:bg-blue-700 rounded-lg shadow-sm transition {{ count($items) == 0 ? 'opacity-50 cursor-not-allowed' : '' }}"
                        {{ count($items) == 0 ? 'disabled' : '' }}>
                        <i class="fa-solid fa-check"></i> Procesar Traslado Inmediato
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
