<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FactoresEstacionales extends Model
{
    protected $table = 'factores_estacionales';

    protected $fillable = [
        'nombre_evento',
        'tipo_factor',
        'categoria_id',
        'almacen_id',
        'mes_inicio',
        'mes_fin',
        'dias_semana',
        'fecha_inicio',
        'fecha_fin',
        'multiplicador_demanda',
        'descripcion',
        'estado',
    ];

    protected $casts = [
        'dias_semana' => 'array',
        'multiplicador_demanda' => 'float',
    ];

    public function categoria()
    {
        return $this->belongsTo(Categorias::class, 'categoria_id');
    }

    public function almacen()
    {
        return $this->belongsTo(Almacenes::class, 'almacen_id');
    }
}
