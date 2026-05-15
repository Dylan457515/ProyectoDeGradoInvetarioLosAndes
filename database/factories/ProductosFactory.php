<?php

namespace Database\Factories;

use App\Models\Categorias;
use App\Models\Productos;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Productos>
 */
class ProductosFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nombre' => $this->faker->sentence(),
            'descripcion' => $this->faker->paragraph(),
            'precio' => $this->faker->randomFloat(2, 1, 1000),
            'categoria_id' => Categorias::all()->random()->id,
        ];
    }
}
