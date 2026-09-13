<?php

namespace Database\Factories;

use App\Models\Book;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Book>
 */
class BookFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'titulo' => fake()->unique()->sentence(3),
            'isbn' => fake()->unique()->bothify('978-##########'),
            'descripcion' => fake()->paragraph(),
            'imagen_portada' => null,
            'stock' => fake()->numberBetween(0, 10),
            'estado' => Book::STATUS_DISPONIBLE,
        ];
    }
}
