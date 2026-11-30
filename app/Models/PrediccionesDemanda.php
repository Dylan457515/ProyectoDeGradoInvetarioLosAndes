<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PrediccionesDemanda extends Model
{
    protected $table = 'predicciones_demanda';
    public $timestamps = false;

    protected $fillable = [
        'almacen_id',
        'producto_id',
        'categoria_id',
        'periodo',
        'cantidad_proyectada',
        'limite_inferior',
        'limite_superior',
        'modelo_utilizado',
        'mape_validacion',
        'version_ejecucion',
        'created_at',
    ];

    protected $casts = [
        'periodo' => 'date',
        'cantidad_proyectada' => 'float',
        'limite_inferior' => 'float',
        'limite_superior' => 'float',
        'mape_validacion' => 'float',
        'created_at' => 'datetime',
    ];

    public function almacen()
    {
        return $this->belongsTo(Almacenes::class, 'almacen_id');
    }

    public function producto()
    {
        return $this->belongsTo(Productos::class, 'producto_id');
    }

    public function categoria()
    {
        return $this->belongsTo(Categorias::class, 'categoria_id');
    }
}
