<?php

namespace Database\Seeders;

use App\Models\Categorias;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class CategoriaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categorias = [
            [
                'nombre' => 'Electrónica',
                'descripcion' => 'Dispositivos electrónicos y gadgets.',
            ],
            [
                'nombre' => 'Ropa',
                'descripcion' => 'Prendas de vestir para todas las edades.',
            ],
            [
                'nombre' => 'Hogar',
                'descripcion' => 'Artículos para el hogar y decoración.',
            ],
            [
                'nombre' => 'Deportes',
                'descripcion' => 'Equipamiento y ropa deportiva.',
            ],
            [
                'nombre' => 'Libros',
                'descripcion' => 'Libros de diversos géneros y autores.',
            ],
        ];

        foreach ($categorias as $categoria) {
            Categorias::create($categoria);
        }
    }
}
