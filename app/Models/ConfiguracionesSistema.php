<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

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
        $cacheKey = "config:{$almacenId}:{$clave}";
        
        return Cache::remember($cacheKey, 3600, function () use ($clave, $default, $almacenId) {
            $query = self::where('clave', $clave);
            if ($almacenId) {
                $config = $query->where('almacen_id', $almacenId)->first();
                if ($config) {
                    return self::castearValor($config->valor, $config->tipo_dato);
                }
            }

            // Fallback a nivel global
            $global = self::where('clave', $clave)->whereNull('almacen_id')->first();
            if ($global) {
                return self::castearValor($global->valor, $global->tipo_dato);
            }

            return $default;
        });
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
