<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Identidades extends Model
{
    protected $fillable = ['nombre'];

    public function proveedores()
    {
        return $this->hasMany(Proveedores::class, 'identidad_id');
    }
}
