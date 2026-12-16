<?php

namespace App\Http\Controllers;

use App\Http\Middleware\ConfirmarAccionSensible;
use App\Http\Responses\PantallaSensible;
use App\Services\AccesoUsuarios;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class ConfirmacionSensibleController
{
    public function estado(Request $request, ConfirmarAccionSensible $confirmacion): JsonResponse|RedirectResponse
    {
        if (!$request->expectsJson()) {
            return to_route('admin.dashboard');
        }

        return response()->json(['vigente' => $confirmacion->vigente($request)], headers: [
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function mostrar(Request $request): Response
    {
        [$seccion] = $this->contexto($request);
        $nonce = Str::random(32);
        $puedeVolver = AccesoUsuarios::correoAdmitido($request->user()->email) || AccesoUsuarios::sitioDemoLocal($request);

        return PantallaSensible::mostrar(view('auth.confirm-password', compact('seccion', 'nonce', 'puedeVolver')), $nonce);
    }

    public function cancelar(Request $request): Response
    {
        [, $volver] = $this->contexto($request);
        $request->session()->forget(['url.intended', 'control.confirmacion_sensible']);

        return redirect()->to($volver);
    }

    private function contexto(Request $request): array
    {
        $contexto = $request->session()->get('control.confirmacion_sensible', []);
        $destino = $contexto['url'] ?? null;
        $accion = $destino === $request->session()->get('url.intended') ? ($contexto['accion'] ?? null) : null;

        return match ($accion) {
            'admin.usuarios.index', 'admin.usuarios.create', 'admin.usuarios.edit' => ['Usuarios', route('admin.usuarios.index')],
            'admin.integraciones.index' => ['Integraciones API', route('admin.integraciones.index')],
            'admin.conteos.show' => ['Conteo físico', $destino],
            'admin.reversiones.show' => ['Devoluciones y anulaciones', $destino],
            'admin.configuracion.modulos.index' => ['Módulos', route('admin.configuracion.modulos.index')],
            'admin.configuracion.index' => ['Seguridad de acceso', route('admin.configuracion.index').'#seguridad'],
            'admin.configuracion.correo.index' => ['Correo saliente', route('admin.configuracion.index')],
            default => ['Mi cuenta', route('admin.dashboard')],
        };
    }
}
