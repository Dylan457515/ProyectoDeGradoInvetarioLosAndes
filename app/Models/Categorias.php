<?php

namespace App\Models;

use App\Models\Concerns\Archivable;
use Illuminate\Database\Eloquent\Model;

class Categorias extends Model
{
    use Archivable;

    protected $fillable = [
        'nombre',
        'descripcion',
        'categoria_padre_id',
    ];

    public function padre()
    {
        return $this->belongsTo(self::class, 'categoria_padre_id');
    }

    public function hijas()
    {
        return $this->hasMany(self::class, 'categoria_padre_id');
    }
    //Relacion de uno a muchos
    public function Productos()
    {
        return $this->hasMany(Productos::class, 'categoria_id');
    }
}
