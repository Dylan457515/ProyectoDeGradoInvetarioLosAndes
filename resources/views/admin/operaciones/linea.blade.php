<div class="grid items-end gap-3 sm:grid-cols-4" data-linea>
    <label class="text-sm">Producto
        <select name="lineas[{{ $indice }}][producto_id]" class="mt-1 w-full rounded-md border-gray-300" required>
            <option value="">Seleccionar</option>
            @foreach ($productos as $producto)
                <option value="{{ $producto->id }}" @selected(($linea['producto_id'] ?? null) == $producto->id)>{{ $producto->nombre }} · {{ $producto->sku }}</option>
            @endforeach
        </select>
    </label>
    <label class="text-sm">{{ $esOrden ? 'Cantidad solicitada' : 'Cantidad contada' }}
        <input type="number" min="{{ $esOrden ? 1 : 0 }}" max="1000000" name="lineas[{{ $indice }}][cantidad]" value="{{ $linea['cantidad'] ?? '' }}" class="mt-1 w-full rounded-md border-gray-300" required>
    </label>
    <label class="text-sm">{{ $esOrden ? 'Precio unitario (Bs.)' : 'Costo unitario para stock nuevo (Bs.)' }}
        <input type="number" min="0" step="{{ $esOrden ? '0.01' : '0.0001' }}" name="lineas[{{ $indice }}][{{ $esOrden ? 'precio' : 'costo' }}]" value="{{ $linea[$esOrden ? 'precio' : 'costo'] ?? '' }}" class="mt-1 w-full rounded-md border-gray-300" @required($esOrden)>
    </label>
    <button type="button" class="justify-self-start rounded-lg border border-gray-300 px-3 py-2 text-sm" data-quitar>Quitar</button>
</div>
