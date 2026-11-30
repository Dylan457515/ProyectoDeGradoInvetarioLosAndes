<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Reversion extends Model
{
    protected $table = 'reversiones';
    protected $fillable = ['documento_id', 'documento_type', 'almacen_id', 'user_id', 'tipo', 'motivo', 'total'];
}
