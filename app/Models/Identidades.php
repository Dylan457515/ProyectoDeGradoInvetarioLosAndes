<?php

namespace App\Models;

use App\Models\Concerns\Archivable;
use Illuminate\Database\Eloquent\Model;

class Identidades extends Model
{
    use Archivable;

    protected $fillable = ['nombre'];

    public function proveedores()
    {
        return $this->hasMany(Proveedores::class, 'identidad_id');
    }
}
