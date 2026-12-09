<?php

namespace App\Services;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class EstadoIntegraciones
{
    public function __construct(private CredencialesIntegraciones $credenciales, private Modulos $modulos) {}

    public function registrar(string $servicio, bool $conectado, string $detalle): void
    {
        try {
            DB::table('estado_integraciones')->upsert([[
                'servicio' => $servicio,
                'huella' => $this->credenciales->huellaEstado($servicio),
                'conectado' => $conectado,
                'detalle' => $detalle,
                'comprobado_at' => now(),
            ]], ['servicio', 'huella'], ['conectado', 'detalle', 'comprobado_at']);
        } catch (QueryException) {
            // El indicador es informativo. Su disponibilidad no condiciona el acceso.
        }
    }

    public function consultar(string $servicio, array $ajustes): array
    {
        $huella = $this->credenciales->huellaEstado($servicio);
        $registros = DB::table('estado_integraciones')->where('servicio', $servicio);
        $ultimo = (clone $registros)->where('huella', $huella)->first(['conectado', 'detalle', 'comprobado_at']);
        if ($servicio === 'gemini' && $ultimo === null) {
            $ultimo = $registros->where('huella', $this->credenciales->huellaEstado($servicio, huellaAnterior: true))
                ->first(['conectado', 'detalle', 'comprobado_at']);
            if ($ultimo !== null) {
                DB::table('estado_integraciones')->insertOrIgnore(['servicio' => $servicio, 'huella' => $huella, ...(array) $ultimo]);
            }
        }
        $completo = match ($servicio) {
            'google' => $ajustes['clave_configurada'] && filled($ajustes['cliente']),
            'captcha' => $ajustes['clave_configurada'] && filled($ajustes['sitio']),
            'gemini' => $ajustes['clave_configurada'],
            'correo' => $ajustes['clave_configurada'] && filled($ajustes['remitente']),
            'inventario' => true,
        };
        $activo = $servicio === 'inventario'
            ? $this->modulos->habilitado('integraciones') && $ajustes['roles'] !== []
            : $ajustes['activo'];
        $estado = match (true) {
            !$completo => 'incompleto',
            !$activo => 'desactivado',
            $ultimo === null => 'pendiente',
            (bool) $ultimo->conectado => 'conectado',
            default => 'error',
        };

        return ['estado' => $estado, 'ultimo' => $ultimo];
    }
}
