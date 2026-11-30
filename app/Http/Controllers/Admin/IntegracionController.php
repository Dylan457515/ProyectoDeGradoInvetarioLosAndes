<?php

namespace App\Http\Controllers\Admin;

use App\Services\Auditoria;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class IntegracionController
{
    public function index(Request $request)
    {
        return response()->view('admin.integraciones.index', [
            'tokens' => $request->user()->tokens()->latest('id')->paginate(15),
        ])->header('Cache-Control', 'no-store, private');
    }

    public function store(Request $request, Auditoria $auditoria)
    {
        $datos = $request->validate([
            'nombre' => 'required|string|max:80',
            'dias' => 'required|integer|min:1|max:90',
            'conteos' => 'nullable|boolean',
        ]);
        $permisos = ['inventario:leer'];
        if ($datos['conteos'] ?? false) {
            Gate::authorize('api-registrar-conteos');
            $permisos[] = 'conteos:registrar';
        }

        $usuario = $request->user();
        $token = DB::transaction(function () use ($usuario, $datos, $permisos, $auditoria) {
            $token = $usuario->createToken($datos['nombre'], $permisos, now()->addDays((int) $datos['dias']));
            $auditoria->registrar([
                'user_id' => $usuario->id, 'almacen_id' => $usuario->almacen_id,
                'tipo_evento' => 'creacion', 'modulo_afectado' => 'tokens_api', 'id_registro_afectado' => $token->accessToken->id,
                'valores_nuevos' => ['nombre' => $datos['nombre'], 'permisos' => $permisos, 'vence' => $token->accessToken->expires_at],
            ]);
            return $token;
        });

        return response()->view('admin.integraciones.token', ['clave' => $token->plainTextToken], 201)
            ->header('Cache-Control', 'no-store, private')
            ->header('Referrer-Policy', 'no-referrer')
            ->header('Content-Security-Policy', "default-src 'self'; script-src 'none'; frame-ancestors 'none'; base-uri 'none'");
    }

    public function destroy(Request $request, int $id, Auditoria $auditoria)
    {
        $usuario = $request->user();
        DB::transaction(function () use ($usuario, $id, $auditoria) {
            $token = $usuario->tokens()->lockForUpdate()->findOrFail($id);
            $token->delete();
            $auditoria->registrar([
                'user_id' => $usuario->id, 'almacen_id' => $usuario->almacen_id,
                'tipo_evento' => 'eliminacion', 'modulo_afectado' => 'tokens_api', 'id_registro_afectado' => $id,
                'valores_anteriores' => ['nombre' => $token->name, 'permisos' => $token->abilities],
            ]);
        });

        return redirect()->route('admin.integraciones.index')->with('status', 'Token revocado.');
    }
}
