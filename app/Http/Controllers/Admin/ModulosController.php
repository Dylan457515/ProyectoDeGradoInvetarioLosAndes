<?php

namespace App\Http\Controllers\Admin;

use App\Services\Modulos;
use App\Services\Auditoria;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ModulosController
{
    public function index(Modulos $modulos)
    {
        return view('admin.configuracion.modulos', [
            'catalogo' => Modulos::CATALOGO,
            'opciones' => Modulos::ESTADOS,
            'estados' => $modulos->estados(),
        ]);
    }

    public function update(Request $request, Modulos $modulos)
    {
        $reglas = ['modulos' => 'required|array:'.implode(',', array_keys(Modulos::CATALOGO))];
        foreach (array_keys(Modulos::CATALOGO) as $modulo) {
            $reglas['modulos.'.$modulo] = ['required', Rule::in(array_keys(Modulos::ESTADOS))];
        }
        $estados = $request->validate($reglas)['modulos'];
        $this->guardar($request, $modulos, $estados);

        return to_route('admin.configuracion.modulos.index')->with('status', 'Preferencias de módulos guardadas.');
    }

    public function restablecer(Request $request, Modulos $modulos)
    {
        $request->validate(['confirmar' => 'accepted']);
        $this->guardar($request, $modulos, []);

        return to_route('admin.configuracion.modulos.index')->with('status', 'Se restauró la disponibilidad inicial de los módulos.');
    }

    private function guardar(Request $request, Modulos $modulos, array $estados): void
    {
        Cache::lock('configuracion-global', 20)->block(5, fn () => DB::transaction(function () use ($request, $modulos, $estados) {
            $anterior = $modulos->estados();
            $nuevo = array_replace(array_fill_keys(array_keys(Modulos::CATALOGO), 'visible'), $estados);
            $cambios = array_diff_assoc($nuevo, $anterior);
            if ($cambios === []) {
                return;
            }

            $modulos->guardar($estados);
            app(Auditoria::class)->registrar([
                'tipo_evento' => 'actualizacion',
                'modulo_afectado' => 'configuraciones_sistema',
                'user_id' => $request->user()->id,
                'almacen_id' => $request->user()->almacen_id,
                'valores_anteriores' => array_intersect_key($anterior, $cambios),
                'valores_nuevos' => $cambios,
            ]);
        }));
    }
}
