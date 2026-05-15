<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Imagenes extends Model
{
    protected $fillable = [
        'ruta',
        'tamano',
        'imagenable_id',
        'imagenable_type',
    ];

    //Relacion polimorfica
    public function Imagenable()
    {
        return $this->morphTo();
    }
}
