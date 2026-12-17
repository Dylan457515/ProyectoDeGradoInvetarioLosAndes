<?php

namespace App\Models;

use App\Models\Concerns\Archivable;
use Illuminate\Database\Eloquent\Model;

class Proveedores extends Model
{
    use Archivable;

    protected $fillable = [
        'identidad_id',
        'numero_documento',
        'nombre',
        'direccion',
        'email',
        'telefono',
    ];

    public function identidad()
    {
        return $this->belongsTo(Identidades::class, 'identidad_id');
    }

    public function ordenes_compras()
    {
        return $this->hasMany(OrdenesCompra::class, 'proveedor_id');
    }

    public function compras()
    {
        return $this->hasMany(Compras::class, 'proveedor_id');
    }
}
