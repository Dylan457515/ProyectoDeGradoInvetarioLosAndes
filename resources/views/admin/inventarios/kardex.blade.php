<x-admin-layout tittle="Kárdex | Control" :breadcrumbs="[['name' => 'Kárdex perpetuo']]">
    <x-filtros-reporte :ruta="route('admin.inventarios.kardex')" :exportar="route('admin.reportes.indice', 'kardex')"
        :filtros="$filtros" :alcance="['almacen' => $almacen]" :total="$movimientos->total()">
            <label class="text-sm">Producto
                <select name="producto" class="block rounded-lg border-gray-300">
                    <option value="">Todos</option>
                    @foreach ($productos as $producto)
                        <option value="{{ $producto->id }}" @selected(($filtros['producto'] ?? null) == $producto->id)>{{ $producto->nombre }}</option>
                    @endforeach
                </select>
            </label>
            <label class="text-sm">Almacén
                <select name="almacen" class="block rounded-lg border-gray-300">
                    @if (!auth()->user()->almacen_id)<option value="">Todos</option>@endif
                    @foreach ($almacenes as $opcion)
                        <option value="{{ $opcion->id }}" @selected($almacen == $opcion->id)>{{ $opcion->nombre }}</option>
                    @endforeach
                </select>
            </label>
    </x-filtros-reporte>
    <x-wire-card title="Kárdex perpetuo">
        <div class="overflow-x-auto">
            <table class="w-full divide-y divide-gray-200 whitespace-nowrap text-sm">
                <thead class="bg-gray-50 text-left">
                    <tr>
                        @foreach (['Fecha de registro', 'Producto', 'Almacén', 'Movimiento', 'Entrada', 'Salida', 'Saldo', 'Costo promedio', 'Valor saldo'] as $titulo)
                            <th scope="col" class="px-3 py-3">{{ $titulo }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($movimientos as $movimiento)
                        <tr>
                            <td class="px-3 py-2">{{ $movimiento->created_at?->format('d/m/Y H:i') }}</td>
                            <td class="px-3 py-2">{{ $movimiento->Productos->nombre }}</td>
                            <td class="px-3 py-2">{{ $movimiento->Almacenes->nombre }}</td>
                            <td class="px-3 py-2">{{ $movimiento->detalle }}</td>
                            <td class="px-3 py-2">{{ $movimiento->cantidad_entrada }}</td>
                            <td class="px-3 py-2">{{ $movimiento->cantidad_salida }}</td>
                            <td class="px-3 py-2 font-semibold">{{ $movimiento->cantidad_balance }}</td>
                            <td class="px-3 py-2">Bs. {{ number_format($movimiento->costo_balance, 4) }}</td>
                            <td class="px-3 py-2">Bs. {{ number_format($movimiento->total_balance, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="px-3 py-6">Sin movimientos para los filtros seleccionados.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $movimientos->links() }}</div>
    </x-wire-card>
</x-admin-layout>
