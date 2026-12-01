<?php

namespace Database\Factories;

use App\Models\Libro;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Libro>
 */
class LibroFactory extends Factory
{
    /**
     * Define el estado predeterminado del modelo.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'titulo' => fake()->unique()->sentence(3),
            'edicion' => fake()->optional()->numerify('#a edición'),
            'ciudad_publicacion' => fake()->optional()->city(),
            'editorial' => fake()->optional()->company(),
            'anio_publicacion' => fake()->optional()->numberBetween(1900, 2026),
            'numero_paginas' => fake()->optional()->numberBetween(40, 1200),
            'volumen' => null,
            'isbn' => fake()->unique()->numerify('978##########'),
            'observaciones' => fake()->optional()->paragraph(),
            'codigo_dewey_cutter' => fake()->optional()->bothify('###.## ???'),
            'imagen_portada' => null,
        ];
    }
}
