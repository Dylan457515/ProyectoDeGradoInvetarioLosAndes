<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Categorias extends Model
{
    protected $fillable = [
        'nombre',
        'descripcion',
    ];
    //Relacion de uno a muchos
    public function Productos()
    {
        return $this->hasMany(Productos::class, 'categoria_id');
    }
}
