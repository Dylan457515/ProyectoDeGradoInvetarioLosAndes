<?php

namespace App\Services;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class RedaccionOperativa
{
    public function __construct(
        private CredencialesIntegraciones $credenciales,
        private Gemini $gemini,
        private EstadoIntegraciones $estados,
    ) {}

    public function seguimiento(bool $recepcionParcial, bool $estimada): ?string
    {
        $recepcion = $recepcionParcial ? 'Existe recepción parcial.' : 'La entrega sigue pendiente.';
        $fecha = $estimada ? 'La fecha de referencia es una estimación interna.' : 'Existe fecha prevista registrada.';

        return $this->generar("Redacta una solicitud breve de seguimiento a un proveedor. {$recepcion} {$fecha} "
            .'Pide una fecha de entrega actualizada y, si es necesario, una alternativa de entrega parcial.');
    }

    public function resumen(?int $quiebres, ?int $conteos, ?int $atrasos): ?string
    {
        $senales = [];
        foreach (['quiebres de stock' => $quiebres, 'conteos pendientes' => $conteos, 'órdenes atrasadas' => $atrasos] as $categoria => $valor) {
            if ($valor !== null) {
                $senales[] = ($valor > 0 ? 'Hay ' : 'Sin ').$categoria;
            }
        }
        if ($senales === []) {
            return null;
        }

        return $this->generar('Redacta un párrafo de lectura para un resumen semanal de inventario. Señales: '
            .implode('. ', $senales).'. Explica qué revisar primero y evita atribuir causas a los resultados.');
    }

    private function generar(string $mensaje): ?string
    {
        $ajustes = $this->credenciales->enAjustes('gemini');
        $modelo = $ajustes['modelo'];
        if (!$ajustes['activo'] || !$ajustes['clave_configurada'] || !is_string($modelo) || !preg_match(Gemini::MODELO, $modelo)) {
            return null;
        }

        $cache = 'control:redaccion:v1:'.hash('sha256', $this->credenciales->huellaEstado('gemini').':'.$mensaje);
        $guardado = Cache::get($cache);
        if (is_string($guardado)) {
            return $guardado;
        }
        try {
            $clave = $this->credenciales->valores('gemini')['secreto'];
            $instruccion = 'Escribe un párrafo en español de hasta cincuenta palabras y en texto plano. Omite saludos, firmas, cifras, referencias, fechas, nombres y enlaces. No hagas promesas ni inventes hechos.';
            $respuesta = $this->gemini->generar($clave, $modelo, $mensaje, $instruccion);
            if (in_array($respuesta->status(), [502, 503, 504], true)) {
                usleep(250_000);
                $respuesta = $this->gemini->generar($clave, $modelo, $mensaje, $instruccion);
            }
        } catch (DecryptException|ConnectionException) {
            $this->estados->registrar('gemini', false, 'No se pudo completar la redacción con Gemini.');
            return null;
        }

        $texto = $respuesta->successful() ? $this->gemini->texto($respuesta) : null;
        $this->estados->registrar('gemini', $texto !== null, $texto !== null
            ? 'Gemini respondió a una solicitud de redacción.'
            : $this->gemini->problema($respuesta));
        $texto = $texto === null ? null : Str::squish($texto);
        if ($texto === null || $texto === '' || mb_strlen($texto) > 440 || preg_match('/[\d<>@]|https?:|www\.|^[#*\x60]/iu', $texto)) {
            return null;
        }

        Cache::put($cache, $texto, now()->addHours(6));

        return $texto;
    }
}
