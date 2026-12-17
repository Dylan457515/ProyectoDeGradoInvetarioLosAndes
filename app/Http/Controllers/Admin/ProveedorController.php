<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Proveedores;
use App\Models\Identidades;
use App\Rules\TelefonoContacto;
use Illuminate\Http\Request;

class ProveedorController extends Controller
{
    public function index()
    {
        return view('admin.proveedores.index');
    }

    public function create()
    {
        $identidades = Identidades::activos()->get();
        return view('admin.proveedores.create', compact('identidades'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'identidad_id' => 'required|exists:identidades,id,archivado_en,NULL',
            'numero_documento' => 'required|string|max:255|unique:proveedores',
            'nombre' => 'required|string|max:255',
            'direccion' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255',
            'telefono' => ['nullable', 'string', 'max:255', new TelefonoContacto],
        ]);

        $proveedor = Proveedores::create($data);

        session()->flash('swal', [
            'icon' => 'success',
            'title' => '¡Proveedor creado!',
        ]);

        return redirect()->route('admin.proveedores.index');
    }

    public function edit(Proveedores $proveedore)
    {
        $identidades = Identidades::activos()->get();
        return view('admin.proveedores.edit', compact('proveedore', 'identidades'));
    }

    public function update(Request $request, Proveedores $proveedore)
    {
        $data = $request->validate([
            'identidad_id' => 'required|exists:identidades,id,archivado_en,NULL',
            'numero_documento' => 'required|string|max:255|unique:proveedores,numero_documento,' . $proveedore->id,
            'nombre' => 'required|string|max:255',
            'direccion' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255',
            'telefono' => ['nullable', 'string', 'max:255', new TelefonoContacto],
        ]);

        $proveedore->update($data);

        session()->flash('swal', [
            'icon' => 'success',
            'title' => '¡Proveedor actualizado!',
        ]);

        return redirect()->route('admin.proveedores.index');
    }
}
