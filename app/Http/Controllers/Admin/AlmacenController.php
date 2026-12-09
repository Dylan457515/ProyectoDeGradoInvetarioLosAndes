<?php

namespace App\Http\Controllers\Admin;

use App\Models\Almacenes;
use Illuminate\Http\Request;

class AlmacenController extends CatalogoController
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

    // Eliminar almacén
    public function destroy(Almacenes $almacene)
    {
        // Validar stock existente
        if ($almacene->inventarios()->count()) {
            session()->flash('swal', [
                'icon' => 'error',
                'title' => '¡No se puede eliminar!',
                'text' => "El almacén '{$almacene->nombre}' no se puede eliminar porque tiene registros de inventario asociados.",
            ]);

            return redirect()->route('admin.almacenes.index');
        }

        if (!$this->eliminarRegistro($almacene)) {
            return redirect()->route('admin.almacenes.index');
        }

        session()->flash('swal', [
            'icon' => 'success',
            'title' => '¡Almacén eliminado!',
            'text' => "El almacén '{$almacene->nombre}' ha sido eliminado exitosamente.",
        ]);

        return redirect()->route('admin.almacenes.index');
    }
}
