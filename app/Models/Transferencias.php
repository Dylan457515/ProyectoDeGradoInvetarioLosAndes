<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Transferencias extends Model
{
    protected $fillable = [
        'tipo',
        'serie',
        'correlativo',
        'solicitud_uuid',
        'fecha',
        'total',
        'observacion',
        'almacen_origen_id',
        'almacen_destino_id',
    ];

    //Relacion de uno a muchos inversa
    public function AlmacenOrigen()
    {
        return $this->belongsTo(Almacenes::class, 'almacen_origen_id');
    }

    //Relacion de uno a muchos inversa
    public function AlmacenDestino()
    {
        return $this->belongsTo(Almacenes::class, 'almacen_destino_id');
    }

    public function detalles()
    {
        return $this->morphMany(DetallesProducto::class, 'detalles');
    }

    //Relacion musho a muchos polimorfica
    public function productos()
    {
        return $this->morphToMany(Productos::class, 'DetallesProducto')
            ->withPivot('cantidad', 'precio', 'subtotal')
            ->withTimestamps();
    }


    
}
