<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrdenesCompra extends Model
{
    protected $table = 'ordenes_compras';

    protected $fillable = [
        'tipo_comprobante',
        'serie',
        'correlativo',
        'fecha',
        'fecha_entrega_prevista',
        'proveedor_id',
        'total',
        'observacion',
        'almacen_id',
        'estado',
    ];

    //Relacion de uno a muchos inversa

    public function Proveedores()
    {
        return $this->belongsTo(Proveedores::class, 'proveedor_id');
    }


    //Relacion de muchos a muchos polimorfica

    public function productos()
    {
        return $this->morphToMany(Productos::class, 'DetallesProducto')
            ->withPivot('cantidad', 'precio', 'subtotal')
            ->withTimestamps();
    }

}
