<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrdenesCompra extends Model
{

    protected $fillable = [
        'tipo_comprobante',
        'serie',
        'correlativo',
        'fecha',
        'proveedor_id',
        'total',
        'observacion',
    ];

    //Relacion de uno a muchos inversa

    public function Proveedores()
    {
        return $this->belongsTo(Proveedores::class);
    }


    //Relacion de muchos a muchos polimorfica

    public function productos()
    {
        return $this->morphToMany(Productos::class, 'DetallesProducto')
            ->withPivot('cantidad', 'precio', 'subtotal')
            ->withTimestamps();
    }

}
