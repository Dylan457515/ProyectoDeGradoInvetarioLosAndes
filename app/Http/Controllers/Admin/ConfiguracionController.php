<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ConfiguracionesSistema;
use App\Models\FactoresEstacionales;
use App\Services\Ajustes;
use App\Services\AparienciaPanel;
use App\Services\Marca;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use PDOException;

class ConfiguracionController extends Controller
{
    public function index(Marca $marca)
    {
        return view('admin.configuracion.index', [
            'campos' => Ajustes::CAMPOS + Ajustes::SEGURIDAD,
            'ajustes' => $marca->datos(),
            'factores' => FactoresEstacionales::orderBy('nombre_evento')->get(),
        ]);
    }

    public function verificarBases()
    {
        $estados = [];
        foreach ([
            'Base principal' => [null, 'inventarios'],
            'Base de auditoría' => ['auditoria', 'registro_auditoria'],
        ] as $nombre => [$conexion, $tabla]) {
            try {
                DB::connection($conexion)->table($tabla)->select('id')->first();
                $estados[$nombre] = true;
            } catch (PDOException) {
                $estados[$nombre] = false;
            }
        }

        return redirect(route('admin.configuracion.index').'#bases-de-datos')->with('estado_bases', [
            'verificado' => now()->format('d/m/Y H:i:s'),
            'conexiones' => $estados,
        ]);
    }

    public function seguridad(Request $request, Ajustes $ajustes)
    {
        $datos = $request->validate(array_map(fn ($campo) => $campo[2], Ajustes::SEGURIDAD));
        Cache::lock('configuracion-global', 20)->block(5, fn () => DB::transaction(
            fn () => $ajustes->guardar($datos, Ajustes::SEGURIDAD)
        ));
        return redirect(route('admin.configuracion.index').'#seguridad')->with('status', 'Política de acceso guardada.');
    }

    public function apariencia(Request $request, Ajustes $ajustes)
    {
        $reglas = array_map(fn ($campo) => $campo[2], Ajustes::APARIENCIA);
        $reglas['tema_panel'] = ['required', 'string', Rule::in([...array_keys(AparienciaPanel::TEMAS), AparienciaPanel::PERSONALIZADO])];
        $datos = $request->validate($reglas);
        Cache::lock('configuracion-global', 20)->block(5, fn () => DB::transaction(
            fn () => $ajustes->guardar($datos, array_intersect_key(Ajustes::APARIENCIA, $datos))
        ));

        return redirect(route('admin.configuracion.index').'#apariencia')->with('status', 'Apariencia del panel guardada.');
    }

    public function estilosPanel(Request $request, Ajustes $ajustes)
    {
        $css = AparienciaPanel::css($ajustes->valores());
        $respuesta = response($css, 200, ['Content-Type' => 'text/css; charset=UTF-8', 'Cache-Control' => 'private, no-cache']);
        $respuesta->setEtag(hash('sha256', $css));
        $respuesta->isNotModified($request);

        return $respuesta;
    }

    public function restablecer(Request $request, Ajustes $ajustes)
    {
        $request->validate(['confirmar_restablecer' => 'accepted']);
        Cache::lock('configuracion-global', 20)->block(5, fn () => DB::transaction(
            fn () => $ajustes->restablecer()
        ));
        return to_route('admin.configuracion.index')->with('status', 'Se restablecieron los ajustes generales y de acceso.');
    }

    public function update(Request $request, Ajustes $ajustes, Marca $marca)
    {
        $reglas = array_map(fn ($campo) => $campo[2], Ajustes::CAMPOS);
        $datos = $request->validate([
            ...$reglas,
            '_seccion' => ['nullable', Rule::in(['identidad', 'marca', 'operacion'])],
            'logo' => 'nullable|file|image|mimes:png,jpg,jpeg,webp|max:2048|dimensions:max_width=2048,max_height=2048',
        ]);
        return Cache::lock('configuracion-global', 20)->block(5, function () use ($request, $ajustes, $marca, $datos) {
            $anterior = $marca->archivo();
            $ruta = null;
            if ($request->hasFile('logo')) {
                $imagen = @imagecreatefromstring($request->file('logo')->get());
                if (! $imagen) {
                    throw ValidationException::withMessages(['logo' => 'La imagen no pudo abrirse.']);
                }
                $ruta = 'marca/'.Str::uuid().'.png';
                imagesavealpha($imagen, true);
                ob_start();
                imagepng($imagen);
                $png = ob_get_clean();
                if (! Storage::disk('local')->put($ruta, $png)) {
                    throw ValidationException::withMessages(['logo' => 'No se pudo guardar la imagen.']);
                }
            }
            try {
                DB::transaction(function () use ($ajustes, $datos, $ruta) {
                    $ajustes->guardar($datos);
                    if ($ruta) {
                        ConfiguracionesSistema::updateOrCreate(['clave' => 'marca.archivo', 'almacen_id' => null],
                            ['valor' => $ruta, 'tipo_dato' => 'texto', 'grupo' => 'sistema']);
                    }
                });
            } catch (\Throwable $error) {
                if ($ruta) {
                    Storage::disk('local')->delete($ruta);
                }
                throw $error;
            }
            if ($ruta && $anterior) {
                Storage::disk('local')->delete($anterior);
            }
            $seccion = $datos['_seccion'] ?? 'identidad';
            $destino = route('admin.configuracion.index').($seccion === 'identidad' ? '' : '#'.$seccion);

            return redirect($destino)->with('status', 'Ajustes guardados.');
        });
    }

    public function factor(Request $request, FactoresEstacionales $factor)
    {
        $factor->update($request->validate([
            'multiplicador_demanda' => 'required|numeric|between:0.1,10',
            'estado' => 'required|in:activo,inactivo',
        ]));
        return redirect(route('admin.configuracion.index').'#estacionalidad')->with('status', 'Factor actualizado.');
    }

    public function original(Marca $marca)
    {
        return response($marca->original(), 200, ['Content-Type' => 'image/png', 'Cache-Control' => 'private, no-store']);
    }

    public function logo(Request $request, Marca $marca)
    {
        abort_unless($marca->datos()['mostrar_logo'] && ($imagen = $marca->imagen()), 404);
        $respuesta = response($imagen, 200, ['Content-Type' => 'image/png', 'Cache-Control' => 'no-cache']);
        $respuesta->setEtag(hash('sha256', $imagen));
        $respuesta->isNotModified($request);
        return $respuesta;
    }

    public function favicon(Request $request, Marca $marca)
    {
        $archivo = $marca->archivo();
        $imagen = $archivo && $marca->datos()['mostrar_logo'] && Storage::disk('local')->exists($archivo)
            ? $marca->imagen() : null;
        $contenido = $imagen ?? '<svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 32 32"/>';

        $respuesta = response($contenido, 200, [
            'Content-Type' => $imagen ? 'image/png' : 'image/svg+xml',
            'Cache-Control' => 'no-cache',
        ]);
        $respuesta->setEtag(hash('sha256', $contenido));
        $respuesta->isNotModified($request);

        return $respuesta;
    }
}
