<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Notificaciones extends Model
{
    protected $table = 'notificaciones';

    protected $fillable = [
        'almacen_id',
        'user_id',
        'tipo_alerta',
        'titulo',
        'mensaje',
        'nivel_criticidad',
        'leido',
    ];

    protected $casts = [
        'leido' => 'boolean',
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
