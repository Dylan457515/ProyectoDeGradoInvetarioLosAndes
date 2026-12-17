<?php

namespace App\Models;

use App\Models\Concerns\Archivable;
use Illuminate\Database\Eloquent\Model;

class Almacenes extends Model
{
    use Archivable;

    public function getConnectionName()
    {
        return config('database.default');
    }
    protected $connection = 'mysql';

    protected $fillable = [
        'nombre',
        'ubicacion',
        'latitud',
        'longitud',
    ];

    public function inventarios()
    {
        return $this->hasMany(Inventarios::class, 'almacen_id');
    }

    public function compras()
    {
        return $this->hasMany(Compras::class, 'almacen_id');
    }

    public function ventas()
    {
        return $this->hasMany(Ventas::class, 'almacen_id');
    }

    public function movimientos()
    {
        return $this->hasMany(Movimientos::class, 'almacen_id');
    }
}
