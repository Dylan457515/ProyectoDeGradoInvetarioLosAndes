<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Categorias;
use Illuminate\Http\Request;

class CategoriaController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return view('admin.categorias.index');
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('admin.categorias.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'nombre' => 'required|string|max:255|unique:categorias',
            'descripcion' => 'nullable|string|max:1000',
        ]);

        $categoria = Categorias::create($data);

        session()->flash('swal', [
            'icon' => 'success',
            'title' => '¡Categoría creada!',
            'text' => "La categoría '{$categoria->nombre}' ha sido creada exitosamente.",
        ]);

        return redirect()->route('admin.categorias.index');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Categorias $categoria)
    {
        return view('admin.categorias.edit', compact('categoria'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Categorias $categoria)
    {
        $data = $request->validate([
            'nombre' => 'required|string|max:255|unique:categorias,nombre,' . $categoria->id,
            'descripcion' => 'nullable|string|max:1000',
        ]);

        $categoria->update($data);

        session()->flash('swal', [
            'icon' => 'success',
            'title' => '¡Categoría actualizada!',
            'text' => "La categoría '{$categoria->nombre}' ha sido actualizada exitosamente.",
        ]);

        return redirect()->route('admin.categorias.edit', $categoria);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Categorias $categoria)
    {

        if ($categoria->Productos()->count()) {
            session()->flash('swal', [
                'icon' => 'error',
                'title' => '¡No se puede eliminar!',
                'text' => "La categoría '{$categoria->nombre}' no se puede eliminar porque tiene productos asociados.",
            ]);

            return redirect()->route('admin.categorias.index', $categoria);
        }

        $categoria->delete();

        session()->flash('swal', [
            'icon' => 'success',
            'title' => '¡Categoría eliminada!',
            'text' => "La categoría '{$categoria->nombre}' ha sido eliminada exitosamente.",
        ]);

        return redirect()->route('admin.categorias.index');
    }
}