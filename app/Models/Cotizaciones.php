<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Cotizaciones extends Model
{
    protected $fillable = [
        'tipo_comprobante',
        'serie',
        'correlativo',
        'fecha',
        'cliente_id',
        'total',
        'observacion',
    ];

    //Relacion de uno a muchos inversa

    public function Clientes()
    {
        return $this->belongsTo(Clientes::class);
    }

    //Relacion musho a muchos polimorfica
    public function productos()
    {
        return $this->morphToMany(Productos::class, 'DetallesProducto')
            ->withPivot('cantidad', 'precio', 'subtotal')
            ->withTimestamps();
    }

}
