<?php

namespace App\Models;

use App\Models\Concerns\Archivable;
use Illuminate\Database\Eloquent\Model;

class Clientes extends Model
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

    //Relacion uno a muchos inversa

    public function identidades()
    {
        return $this->belongsTo(Identidades::class);
    }

    //Relacion uno a muchos

    public function cotizaciones()
    {
        return $this->hasMany(Cotizaciones::class);
    }


    public function ventas()
    {
        return $this->hasMany(Ventas::class);
    }
    
}
