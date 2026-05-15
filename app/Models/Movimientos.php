<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Movimientos extends Model
{
    protected $fillable = [
        'tipo',
        'serie',
        'correlativo',
        'fecha',
        'almacen_id',
        'total',
        'observacion',
        'razon_id',
    ];

        //Relacion musho a muchos polimorfica
    public function productos()
    {
        return $this->morphToMany(Productos::class, 'DetallesProducto')
            ->withPivot('cantidad', 'precio', 'subtotal')
            ->withTimestamps();
    }

}
