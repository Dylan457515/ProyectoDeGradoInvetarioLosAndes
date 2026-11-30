<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ConteoInventario extends Model
{
    protected $table = 'conteos_inventario';
    protected $fillable = ['almacen_id', 'user_id', 'resuelto_por', 'estado', 'motivo'];
}
