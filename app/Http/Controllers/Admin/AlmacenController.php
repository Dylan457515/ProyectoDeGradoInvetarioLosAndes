<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Almacenes;
use Illuminate\Http\Request;

class AlmacenController extends Controller
{
    private const REGLAS_UBICACION = [
        'ubicacion' => 'nullable|required_with:latitud,longitud|string|max:255',
        'latitud' => 'nullable|required_with:longitud|numeric|between:-90,90',
        'longitud' => 'nullable|required_with:latitud|numeric|between:-180,180',
    ];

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
            ...self::REGLAS_UBICACION,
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
            ...self::REGLAS_UBICACION,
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
