<?php

namespace App\Http\Controllers\Admin;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class UbicacionAlmacenController
{
    public function buscar(Request $request)
    {
        $datos = $request->validate(['q' => 'required|string|min:3|max:150']);

        return $this->consultar('/api', [
            'q' => $datos['q'], 'countrycode' => 'BO',
            'lat' => -16.507, 'lon' => -68.177, 'limit' => 5,
        ]);
    }

    public function direccion(Request $request)
    {
        $datos = $request->validate([
            'lat' => 'required|numeric|between:-90,90',
            'lon' => 'required|numeric|between:-180,180',
        ]);

        return $this->consultar('/reverse', [
            'lat' => round((float) $datos['lat'], 6),
            'lon' => round((float) $datos['lon'], 6),
            'limit' => 1, 'radius' => 0.3,
        ]);
    }

    private function consultar(string $ruta, array $parametros)
    {
        $servidor = rtrim(config('services.photon.url'), '/');
        $clave = 'ubicaciones:'.hash('sha256', $servidor.$ruta.json_encode($parametros, JSON_THROW_ON_ERROR));
        $resultados = Cache::get($clave);
        if ($resultados !== null) {
            return response()->json($resultados);
        }

        try {
            $respuesta = Http::acceptJson()->withHeaders(['Accept-Language' => 'es'])
                ->connectTimeout(3)->timeout(5)->get($servidor.$ruta, $parametros);
        } catch (ConnectionException) {
            return response()->json(['message' => 'El buscador no está disponible. Puedes usar el mapa y escribir una referencia.'], 503);
        }

        $lugares = $respuesta->json('features');
        if (!$respuesta->successful() || !is_array($lugares)) {
            return response()->json(['message' => 'El buscador no está disponible. Puedes usar el mapa y escribir una referencia.'], 503);
        }

        $resultados = collect($lugares)->map(function (array $lugar) {
            [$lon, $lat] = array_pad(data_get($lugar, 'geometry.coordinates', []), 2, null);
            $datos = $lugar['properties'] ?? [];
            $partes = array_filter([
                $datos['name'] ?? null,
                trim(($datos['street'] ?? '').' '.($datos['housenumber'] ?? '')),
                $datos['district'] ?? null, $datos['city'] ?? null,
                $datos['state'] ?? null, $datos['country'] ?? null,
            ]);
            if (!$partes || !is_numeric($lat) || !is_numeric($lon)) {
                return null;
            }

            return ['direccion' => Str::limit(implode(', ', array_unique($partes)), 255, ''), 'lat' => $lat, 'lon' => $lon];
        })->filter()->values()->all();

        Cache::put($clave, $resultados, now()->addDay());

        return response()->json($resultados);
    }
}
