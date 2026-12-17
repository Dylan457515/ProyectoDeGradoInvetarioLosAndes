<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Clientes;
use App\Models\Identidades;
use App\Rules\NombrePersona;
use App\Rules\TelefonoContacto;
use Illuminate\Http\Request;

class ClienteController extends Controller
{
    // Listar clientes
    public function index()
    {
        return view('admin.clientes.index');
    }

    // Formulario de creación
    public function create()
    {
        $identidades = Identidades::activos()->get();
        return view('admin.clientes.create', compact('identidades'));
    }

    // Guardar cliente
    public function store(Request $request)
    {
        $data = $request->validate([
            'identidad_id' => 'required|exists:identidades,id,archivado_en,NULL',
            'numero_documento' => 'required|string|max:255|unique:clientes',
            'nombre' => ['required', 'string', 'max:255', new NombrePersona],
            'telefono' => ['nullable', 'string', 'max:255', new TelefonoContacto],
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
        $identidades = Identidades::activos()->get();
        return view('admin.clientes.edit', compact('cliente', 'identidades'));
    }

    // Actualizar cliente
    public function update(Request $request, Clientes $cliente)
    {
        $data = $request->validate([
            'identidad_id' => 'required|exists:identidades,id,archivado_en,NULL',
            'numero_documento' => 'required|string|max:255|unique:clientes,numero_documento,' . $cliente->id,
            'nombre' => ['required', 'string', 'max:255', new NombrePersona],
            'telefono' => ['nullable', 'string', 'max:255', new TelefonoContacto],
        ]);

        $cliente->update($data);

        session()->flash('swal', [
            'icon' => 'success',
            'title' => '¡Cliente actualizado!',
        ]);

        return redirect()->route('admin.clientes.index');
    }
}
