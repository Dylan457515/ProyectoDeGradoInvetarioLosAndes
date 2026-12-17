<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Compras extends Model
{
    protected $fillable = [
        'tipo_comprobante',
        'serie',
        'correlativo',
        'solicitud_uuid',
        'referencia_proveedor',
        'fecha',
        'orden_compra_id',
        'proveedor_id',
        'almacen_id',
        'total',
        'observacion',
    ];

    // Relación con proveedores
    public function Proveedores()
    {
        return $this->belongsTo(Proveedores::class, 'proveedor_id');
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
