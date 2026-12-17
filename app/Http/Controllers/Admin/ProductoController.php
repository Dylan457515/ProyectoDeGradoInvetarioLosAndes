<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Productos;
use App\Models\Categorias;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ProductoController extends Controller
{
    // Listar productos
    public function index()
    {
        return view('admin.productos.index');
    }

    // Formulario de creación
    public function create()
    {
        $categorias = Categorias::activos()->get();
        return view('admin.productos.create', compact('categorias'));
    }

    // Guardar producto
    public function store(Request $request)
    {
        $data = $request->validate([
            'nombre' => 'required|string|max:255',
            'descripcion' => 'nullable|string|max:1000',
            'codigo_barras' => 'nullable|string|max:255|unique:productos',
            'precio' => 'required|numeric|min:0',
            'stock_minimo' => 'required|integer|min:0|max:1000000',
            'categoria_id' => 'required|exists:categorias,id,archivado_en,NULL',
        ], ['codigo_barras.unique' => 'Este código de barras ya pertenece a otro producto.']);

        $data['sku'] = 'LA-'.Str::ulid();
        $producto = Productos::create($data);

        session()->flash('swal', [
            'icon' => 'success',
            'title' => '¡Producto creado!',
            'text' => "El producto '{$producto->nombre}' ha sido creado exitosamente.",
        ]);

        return redirect()->route('admin.productos.index');
    }

    // Formulario de edición
    public function edit(Productos $producto)
    {
        $categorias = Categorias::activos()->get();
        return view('admin.productos.edit', compact('producto', 'categorias'));
    }

    // Actualizar producto
    public function update(Request $request, Productos $producto)
    {
        $data = $request->validate([
            'nombre' => 'required|string|max:255',
            'descripcion' => 'nullable|string|max:1000',
            'codigo_barras' => 'nullable|string|max:255|unique:productos,codigo_barras,' . $producto->id,
            'precio' => 'required|numeric|min:0',
            'stock_minimo' => 'required|integer|min:0|max:1000000',
            'categoria_id' => 'required|exists:categorias,id,archivado_en,NULL',
        ], ['codigo_barras.unique' => 'Este código de barras ya pertenece a otro producto.']);

        $data['sku'] = $producto->sku ?? 'LA-'.Str::ulid();
        $producto->update($data);

        session()->flash('swal', [
            'icon' => 'success',
            'title' => '¡Producto actualizado!',
            'text' => "El producto '{$producto->nombre}' ha sido actualizado exitosamente.",
        ]);

        return redirect()->route('admin.productos.edit', $producto);
    }
}
