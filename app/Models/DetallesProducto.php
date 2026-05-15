<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DetallesProducto extends Model
{
    protected $table = 'detalles_productos';

    protected $fillable = [
        'producto_id',
        'detalles_type',
        'detalles_id',
        'cantidad',
        'precio',
        'subtotal',
    ];

    public function producto()
    {
        return $this->belongsTo(Productos::class, 'producto_id');
    }

    public function detalles()
    {
        return $this->morphTo();
    }
}
