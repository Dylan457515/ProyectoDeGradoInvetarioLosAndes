<?php

namespace App\Http\Controllers\Admin;

use App\Models\Clientes;
use App\Models\Identidades;
use Illuminate\Http\Request;

class ClienteController extends CatalogoController
{
    // Listar clientes
    public function index()
    {
        return view('admin.clientes.index');
    }

    // Formulario de creación
    public function create()
    {
        $identidades = Identidades::all();
        return view('admin.clientes.create', compact('identidades'));
    }

    // Guardar cliente
    public function store(Request $request)
    {
        $data = $request->validate([
            'identidad_id' => 'required|exists:identidades,id',
            'numero_documento' => 'required|string|max:255|unique:clientes',
            'nombre' => 'required|string|max:255',
        ]);

        Clientes::create($data);

        session()->flash('swal', [
            'icon' => 'success',
            'title' => '¡Cliente registrado!',
        ]);

        return redirect()->route('admin.clientes.index');
    }

    // Formulario de edición
    public function edit(Clientes $cliente)
    {
        $identidades = Identidades::all();
        return view('admin.clientes.edit', compact('cliente', 'identidades'));
    }

    // Actualizar cliente
    public function update(Request $request, Clientes $cliente)
    {
        $data = $request->validate([
            'identidad_id' => 'required|exists:identidades,id',
            'numero_documento' => 'required|string|max:255|unique:clientes,numero_documento,' . $cliente->id,
            'nombre' => 'required|string|max:255',
        ]);

        $cliente->update($data);

        session()->flash('swal', [
            'icon' => 'success',
            'title' => '¡Cliente actualizado!',
        ]);

        return redirect()->route('admin.clientes.index');
    }

    // Eliminar cliente
    public function destroy(Clientes $cliente)
    {
        if (!$this->eliminarRegistro($cliente)) {
            return redirect()->route('admin.clientes.index');
        }

        session()->flash('swal', [
            'icon' => 'success',
            'title' => '¡Cliente eliminado!',
        ]);

        return redirect()->route('admin.clientes.index');
    }
}
