<?php

namespace App\Services;

use App\Models\Compras;
use App\Models\ConfiguracionesSistema;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Comprobantes
{
    public static function serieCompra(): string
    {
        return ConfiguracionesSistema::obtener('compras.serie_predeterminada', 'C001');
    }

    public static function bloquearNumeracion(string $documento): void
    {
        DB::table('secuencias_comprobantes')->where('clave', $documento)->lockForUpdate()->firstOrFail();
    }

    // Compras directas y recepciones comparten la numeración interna.
    public static function crearCompra(array $datos): Compras
    {
        $serie = self::serieCompra();
        $referencia = $datos['referencia_proveedor'] ?? null;
        $referencia = filled($referencia) ? strtoupper(trim($referencia)) : null;
        $compras = Compras::where('proveedor_id', $datos['proveedor_id'])
            ->where('tipo_comprobante', $datos['tipo_comprobante']);
        $mensaje = 'Ya existe una compra con esta referencia del proveedor.';

        // Las compras anteriores guardaban la referencia en serie y correlativo.
        if ($referencia !== null && preg_match('/^(.+)-(\d{1,10})\z/u', $referencia, $partes)
            && (int) $partes[2] <= 2147483647
            && (clone $compras)->whereNull('solicitud_uuid')->whereRaw('UPPER(serie) = ?', [$partes[1]])
                ->where('correlativo', (int) $partes[2])->exists()) {
            throw ValidationException::withMessages(['referencia_proveedor' => $mensaje]);
        }

        $correlativo = self::siguiente(Compras::where('serie', $serie));

        return self::crear(fn () => Compras::create([
            ...$datos,
            'serie' => $serie,
            'correlativo' => $correlativo,
            'referencia_proveedor' => $referencia,
        ]), $referencia !== null ? $mensaje : 'No se pudo asignar un número a la compra. Vuelve a intentarlo.',
            $referencia !== null ? 'referencia_proveedor' : 'correlativo');
    }

    public static function siguiente(Builder $documentos): int
    {
        $ultimo = (int) $documentos->max('correlativo');
        if ($ultimo >= 2147483647) {
            throw ValidationException::withMessages(['correlativo' => 'Se agotaron los números de comprobante disponibles para esta serie.']);
        }

        return $ultimo + 1;
    }

    public static function crear(Closure $crear, string $mensaje, string $campo = 'correlativo'): mixed
    {
        try {
            return $crear();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([$campo => $mensaje]);
        }
    }
}
