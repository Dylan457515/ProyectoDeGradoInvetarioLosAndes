<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Almacenes;
use Illuminate\Http\Request;

class AlmacenController extends Controller
{
    // Listar almacenes
    public function index()
    {
        return view('admin.almacenes.index');
    }

    // Formulario de creación
    public function create()
    {
        return view('admin.almacenes.create');
    }

    // Guardar almacén
    public function store(Request $request)
    {
        $data = $request->validate([
            'nombre' => 'required|string|max:255|unique:almacenes',
            'ubicacion' => 'nullable|string|max:1000',
        ]);

        $almacen = Almacenes::create($data);

        session()->flash('swal', [
            'icon' => 'success',
            'title' => '¡Almacén creado!',
            'text' => "El almacén '{$almacen->nombre}' ha sido creado exitosamente.",
        ]);

        return redirect()->route('admin.almacenes.index');
    }

    // Formulario de edición
    public function edit(Almacenes $almacene)
    {
        return view('admin.almacenes.edit', ['almacen' => $almacene]);
    }

    // Actualizar almacén
    public function update(Request $request, Almacenes $almacene)
    {
        $data = $request->validate([
            'nombre' => 'required|string|max:255|unique:almacenes,nombre,' . $almacene->id,
            'ubicacion' => 'nullable|string|max:1000',
        ]);

        $almacene->update($data);

        session()->flash('swal', [
            'icon' => 'success',
            'title' => '¡Almacén actualizado!',
            'text' => "El almacén '{$almacene->nombre}' ha sido actualizado exitosamente.",
        ]);

        return redirect()->route('admin.almacenes.edit', $almacene);
    }
}
