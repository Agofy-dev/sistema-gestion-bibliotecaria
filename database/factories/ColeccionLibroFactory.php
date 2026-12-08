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
            'tipo' => fake()->optional()->randomElement(['Fondo', 'Serie', 'Donación', 'Referencia']),
            'editorial' => fake()->optional()->company(),
            'anio' => fake()->optional()->numberBetween(1900, 2026),
        ];
    }
}
