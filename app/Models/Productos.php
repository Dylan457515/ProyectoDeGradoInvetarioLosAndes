<?php

namespace App\Models;

use App\Models\Concerns\Archivable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Productos extends Model
{
    use Archivable;
    use HasFactory;

    protected $fillable = [
        'nombre',
        'descripcion',
        'sku',
        'codigo_barras',
        'precio',
        'stock_minimo',
        'categoria_id',
    ];

    // Relación con categorías
    public function Categorias()
    {
        return $this->belongsTo(Categorias::class, 'categoria_id');
    }

    // Relación con inventarios
    public function inventarios()
    {
        return $this->hasMany(Inventarios::class, 'producto_id');
    }

    // Relación con imágenes
    public function Imagenes()
    {
        return $this->morphMany(Imagenes::class, 'imagenable');
    }

}
