<?php

namespace App\Http\Controllers\Admin;

use App\Models\Categorias;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CategoriaController extends CatalogoController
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
        $padres = Categorias::whereNull('categoria_padre_id')->orderBy('nombre')->get();
        return view('admin.categorias.create', compact('padres'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'nombre' => 'required|string|max:255|unique:categorias',
            'descripcion' => 'nullable|string|max:1000',
            'categoria_padre_id' => ['nullable', Rule::exists('categorias', 'id')->whereNull('categoria_padre_id')],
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
        $padres = Categorias::whereNull('categoria_padre_id')->whereKeyNot($categoria->id)->orderBy('nombre')->get();
        return view('admin.categorias.edit', compact('categoria', 'padres'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Categorias $categoria)
    {
        $data = $request->validate([
            'nombre' => 'required|string|max:255|unique:categorias,nombre,' . $categoria->id,
            'descripcion' => 'nullable|string|max:1000',
            'categoria_padre_id' => [
                'nullable',
                Rule::prohibitedIf($categoria->hijas()->exists()),
                Rule::notIn([$categoria->id]),
                Rule::exists('categorias', 'id')->whereNull('categoria_padre_id'),
            ],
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

        if ($categoria->Productos()->exists() || $categoria->hijas()->exists()) {
            session()->flash('swal', [
                'icon' => 'error',
                'title' => '¡No se puede eliminar!',
                'text' => "La categoría tiene productos o subcategorías asociadas.",
            ]);

            return redirect()->route('admin.categorias.index', $categoria);
        }

        if (!$this->eliminarRegistro($categoria)) {
            return redirect()->route('admin.categorias.index');
        }

        session()->flash('swal', [
            'icon' => 'success',
            'title' => '¡Categoría eliminada!',
            'text' => "La categoría '{$categoria->nombre}' ha sido eliminada exitosamente.",
        ]);

        return redirect()->route('admin.categorias.index');
    }
}
