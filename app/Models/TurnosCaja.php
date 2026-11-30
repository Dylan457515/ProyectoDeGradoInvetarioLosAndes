<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TurnosCaja extends Model
{
    protected $table = 'turnos_caja';

    protected $fillable = [
        'almacen_id',
        'user_id',
        'turno',
        'monto_apertura',
        'monto_esperado',
        'monto_contado',
        'diferencia',
        'estado',
        'abierto_en',
        'cerrado_en',
        'venta_inicial_id',
        'reversion_inicial_id',
    ];

    protected $casts = [
        'monto_apertura' => 'float',
        'monto_esperado' => 'float',
        'monto_contado' => 'float',
        'diferencia' => 'float',
        'abierto_en' => 'datetime',
        'cerrado_en' => 'datetime',
    ];

    public function almacen()
    {
        return $this->belongsTo(Almacenes::class, 'almacen_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
