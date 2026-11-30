<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Inventarios extends Model
{
    protected $fillable = [
        'detalle',
        'cantidad_entrada',
        'costo_entrada',
        'total_entrada',
        'cantidad_salida',
        'costo_salida',
        'total_salida',
        'cantidad_balance',
        'costo_balance',
        'total_balance',
        'producto_id',
        'almacen_id',
        'inventariable_id',
        'inventariable_type'
    ];

    //Relacion de uno a muchos inversa
    public function Productos()
    {
        return $this->belongsTo(Productos::class, 'producto_id');
    }

    //Relacion de uno a muchos inversa
    public function Almacenes()
    {
        return $this->belongsTo(Almacenes::class, 'almacen_id');
    }

    //Relacion polimorfica
    public function Inventariable()
    {
        return $this->morphTo();
    }


}
