<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Ventas extends Model
{
    protected $fillable = [
        'tipo_comprobante',
        'serie',
        'correlativo',
        'fecha',
        'cotizaciones_id',
        'cliente_id',
        'almacen_id',
        'total',
        'observacion',
    ];

    // Relación con clientes
    public function cliente()
    {
        return $this->belongsTo(Clientes::class, 'cliente_id');
    }

    // Relación con almacenes
    public function Almacenes()
    {
        return $this->belongsTo(Almacenes::class, 'almacen_id');
    }

    // Detalles de productos
    public function detalles()
    {
        return $this->morphMany(DetallesProducto::class, 'detalles');
    }

    // Movimientos de inventario
    public function inventarios()
    {
        return $this->morphMany(Inventarios::class, 'inventariable');
    }
}
