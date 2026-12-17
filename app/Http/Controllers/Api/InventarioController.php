<?php

namespace App\Http\Controllers\Api;

use App\Models\Almacenes;
use App\Models\Productos;
use App\Services\Kardex;
use Illuminate\Http\Request;

class InventarioController
{
    public function almacenes(Request $request)
    {
        $limite = $request->user()->limiteAlmacen();

        return response()->json(['data' => Almacenes::activos()->when($limite, fn ($query) => $query->whereKey($limite))
            ->orderBy('nombre')->get(['id', 'nombre'])]);
    }

    public function existencias(Request $request, Kardex $kardex)
    {
        $datos = $request->validate([
            'almacen_id' => 'nullable|integer|exists:almacenes,id',
            'sku' => 'nullable|string|max:100',
            'por_pagina' => 'nullable|integer|min:1|max:100',
        ]);
        $almacen = isset($datos['almacen_id']) ? (int) $datos['almacen_id'] : $request->user()->limiteAlmacen();
        abort_if($almacen && !$request->user()->puedeOperarAlmacen($almacen), 403);

        return $kardex->existencias($almacen)
            ->when($datos['sku'] ?? null, fn ($query, $sku) => $query->where('productos.sku', $sku))
            ->reorder('productos.id')->orderBy('almacenes.id')
            ->paginate($datos['por_pagina'] ?? 25)->withQueryString();
    }

    public function producto(string $sku)
    {
        $producto = Productos::where('sku', $sku)->firstOrFail(['id', 'sku', 'nombre', 'stock_minimo']);

        return response()->json(['data' => $producto]);
    }
}
