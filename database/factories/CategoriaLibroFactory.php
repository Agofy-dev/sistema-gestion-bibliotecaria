<?php

namespace Database\Factories;

use App\Models\CategoriaLibro;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CategoriaLibro>
 */
class CategoriaLibroFactory extends Factory
{
    /**
     * Define el estado predeterminado del modelo.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nombre' => fake()->unique()->company(),
            'descripcion' => fake()->optional()->sentence(),
        ];
    }
}
