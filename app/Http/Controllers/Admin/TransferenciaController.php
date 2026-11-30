<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Transferencias;
use Illuminate\Http\Request;

class TransferenciaController extends Controller
{
    public function index()
    {
        return view('admin.transferencias.index');
    }

    public function create()
    {
        return view('admin.transferencias.create');
    }

    public function show(Transferencias $transferencia)
    {
        return view('admin.transferencias.show', compact('transferencia'));
    }
}
