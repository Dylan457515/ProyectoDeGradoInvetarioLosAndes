<?php

namespace App\Http\Controllers\Admin;

use App\Models\Identidades;
use Illuminate\Http\Request;

class IdentidadController extends CatalogoController
{
    public function index()
    {
        return view('admin.identidades.index');
    }

    public function create()
    {
        return view('admin.identidades.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nombre' => 'required|string|max:255|unique:identidades',
        ]);

        $identidad = Identidades::create($data);

        session()->flash('swal', [
            'icon' => 'success',
            'title' => '¡Identidad creada!',
            'text' => "El tipo de identidad '{$identidad->nombre}' ha sido creado.",
        ]);

        return redirect()->route('admin.identidades.index');
    }

    public function edit(Identidades $identidade)
    {
        return view('admin.identidades.edit', compact('identidade'));
    }

    public function update(Request $request, Identidades $identidade)
    {
        $data = $request->validate([
            'nombre' => 'required|string|max:255|unique:identidades,nombre,' . $identidade->id,
        ]);

        $identidade->update($data);

        session()->flash('swal', [
            'icon' => 'success',
            'title' => '¡Identidad actualizada!',
            'text' => "El tipo de identidad '{$identidade->nombre}' ha sido actualizado.",
        ]);

        return redirect()->route('admin.identidades.index');
    }

    public function destroy(Identidades $identidade)
    {
        if (!$this->eliminarRegistro($identidade)) {
            return redirect()->route('admin.identidades.index');
        }

        session()->flash('swal', [
            'icon' => 'success',
            'title' => '¡Identidad eliminada!',
        ]);

        return redirect()->route('admin.identidades.index');
    }
}
