<?php

namespace App\Services;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Auditoria
{
    public function registrar(array $evento): void
    {
        DB::table('auditoria_pendiente')->insert([
            ...$evento,
            'evento_uuid' => (string) Str::uuid(),
            'valores_anteriores' => isset($evento['valores_anteriores'])
                ? json_encode($evento['valores_anteriores'], JSON_THROW_ON_ERROR) : null,
            'valores_nuevos' => isset($evento['valores_nuevos'])
                ? json_encode($evento['valores_nuevos'], JSON_THROW_ON_ERROR) : null,
            'origen' => $evento['origen'] ?? 'aplicacion',
            'direccion_ip' => request()->ip(),
            'agente_usuario' => mb_substr(request()->userAgent() ?? '', 0, 255),
            'created_at' => now('UTC')->format('Y-m-d H:i:s.u'),
        ]);
    }

    public function sincronizar(): int
    {
        $pendientes = DB::table('auditoria_pendiente')->whereNull('entregado_at')->orderBy('id')->limit(250)->get();
        $destino = DB::connection('auditoria')->table('registro_auditoria');

        foreach ($pendientes as $evento) {
            $datos = (array) $evento;
            unset($datos['id'], $datos['entregado_at']);
            try {
                $destino->insert($datos);
            } catch (QueryException $error) {
                // Una entrega previa puede haber llegado antes de guardar el acuse local.
                if ((int) ($error->errorInfo[1] ?? 0) !== 1062 ||
                    ! $destino->where('evento_uuid', $evento->evento_uuid)->exists()) {
                    throw $error;
                }
                $destino = DB::connection('auditoria')->table('registro_auditoria');
            }
            DB::table('auditoria_pendiente')->where('id', $evento->id)
                ->update(['entregado_at' => now('UTC')->format('Y-m-d H:i:s.u')]);
        }

        return $pendientes->count();
    }
}
