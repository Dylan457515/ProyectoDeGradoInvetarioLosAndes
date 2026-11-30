<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class ConfiguracionesSistema extends Model
{
    protected $table = 'configuraciones_sistema';

    protected $fillable = [
        'almacen_id',
        'clave',
        'valor',
        'tipo_dato',
        'grupo',
        'descripcion',
    ];

    public function almacen()
    {
        return $this->belongsTo(Almacenes::class, 'almacen_id');
    }

    public static function obtener(string $clave, $default = null, $almacenId = null)
    {
        $config = $almacenId ? self::buscar($clave, $almacenId) : null;
        $config ??= self::buscar($clave, null);
        return $config ? self::castearValor($config['valor'], $config['tipo_dato']) : $default;
    }

    private static function buscar(string $clave, $almacenId): ?array
    {
        $config = Cache::remember("ajuste:{$almacenId}:{$clave}", 3600, fn () =>
            self::where('clave', $clave)->where('almacen_id', $almacenId)
                ->first(['valor', 'tipo_dato'])?->getAttributes() ?? []
        );
        return $config ?: null;
    }

    protected static function booted(): void
    {
        $invalidar = function (self $config) {
            $limpiar = function () use ($config) {
                Cache::forget("ajuste:{$config->almacen_id}:{$config->clave}");
                if ($config->almacen_id === null) {
                    Cache::forget(\App\Services\Ajustes::CACHE);
                }
            };
            if (DB::transactionLevel() > 0) {
                DB::afterCommit($limpiar);
            } else {
                $limpiar();
            }
        };
        static::saved($invalidar);
        static::deleted($invalidar);
    }

    public function valorTipado()
    {
        return self::castearValor($this->valor, $this->tipo_dato);
    }

    private static function castearValor($valor, string $tipo)
    {
        return match ($tipo) {
            'numero' => is_numeric($valor) ? (float) $valor : 0,
            'booleano' => filter_var($valor, FILTER_VALIDATE_BOOLEAN),
            'json' => json_decode($valor, true),
            default => (string) $valor,
        };
    }
}
