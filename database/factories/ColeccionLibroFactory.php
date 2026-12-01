<?php

namespace Database\Factories;

use App\Models\ColeccionLibro;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ColeccionLibro>
 */
class ColeccionLibroFactory extends Factory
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
