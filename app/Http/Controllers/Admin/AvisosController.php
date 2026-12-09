<?php

namespace App\Http\Controllers\Admin;

use App\Services\AvisosOperativos;
use Illuminate\Http\Request;

class AvisosController
{
    public function abrir(Request $request, string $id)
    {
        $aviso = AvisosOperativos::consultaPara($request->user())->findOrFail($id);
        $aviso->markAsRead();

        return redirect($aviso->data['ruta']);
    }

    public function leerTodos(Request $request)
    {
        AvisosOperativos::consultaPara($request->user())->whereNull('read_at')->update(['read_at' => now()]);

        return $request->expectsJson() ? response()->noContent() : back();
    }
}
