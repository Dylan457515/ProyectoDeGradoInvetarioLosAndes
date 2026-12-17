<div>
    <x-wire-card title="Existencias Actuales por Almacén">
        <div class="mb-6 flex flex-col md:flex-row gap-4 justify-between">
            <div class="w-full md:w-1/3">
                <x-wire-input wire:model.live="search" maxlength="100" placeholder="Buscar por nombre o SKU..." />
            </div>
            <x-exportar-reportes :ruta="route('admin.reportes.indice', 'existencias')" :filtros="['buscar' => $search]" />
        </div>
        <p class="mb-3 text-sm font-semibold text-slate-700">{{ count($reporte) }} {{ count($reporte) === 1 ? 'producto coincide' : 'productos coinciden' }} · {{ $cantidadSaldos }} {{ $cantidadSaldos === 1 ? 'registro' : 'registros' }} en la exportación</p>

        <div class="overflow-x-auto border rounded-lg">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-bold text-gray-500 uppercase">Producto</th>
                        <th class="px-4 py-3 text-left text-xs font-bold text-gray-500 uppercase">SKU</th>
                        @foreach($almacenes as $almacen)
                            <th class="px-4 py-3 text-center text-xs font-bold text-blue-600 uppercase bg-blue-50 border-x">
                                {{ $almacen->nombre }}
                            </th>
                        @endforeach
                        <th class="px-4 py-3 text-center text-xs font-bold text-green-700 uppercase bg-green-50">
                            Total General
                        </th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($reporte as $item)
                        <tr class="hover:bg-gray-50 transition">
                            <td class="px-4 py-3">
                                <div class="text-sm font-bold text-gray-900">{{ $item['nombre'] }}</div>
                                <div class="text-xs text-gray-500">{{ $item['categoria'] }}</div>
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-500">{{ $item['sku'] }}</td>
                            @foreach($almacenes as $almacen)
                                <td class="px-4 py-3 text-center border-x">
                                    @php
                                        $cantidad = $item['existencias']->get($almacen->id);
                                    @endphp
                                    @if ($cantidad === null)
                                        <span class="text-xs text-slate-500">Sin movimientos</span>
                                    @else
                                        <span class="px-2 py-1 rounded-full text-xs font-black {{ $cantidad > $item['minimo'] ? 'bg-blue-100 text-blue-800' : 'bg-red-100 text-red-800' }}">
                                            {{ $cantidad }}{{ $cantidad == 0 ? ' · Agotado' : ($cantidad <= $item['minimo'] ? ' · Bajo' : '') }}
                                        </span>
                                    @endif
                                </td>
                            @endforeach
                            <td class="px-4 py-3 text-center bg-green-50/30">
                                <span class="text-sm font-black text-green-700">
                                    {{ $item['total'] }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ count($almacenes) + 3 }}" class="px-4 py-8 text-center text-gray-500 italic">
                                No se encontraron productos con movimientos de inventario para esta selección.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4 p-3 bg-gray-50 rounded text-xs text-gray-600 border border-dashed border-gray-300">
            Nota: Las cantidades mostradas corresponden al balance final registrado en el Kárdex para cada sucursal.
        </div>
    </x-wire-card>
</div>
