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
            'title' => fake()->unique()->sentence(3),
            'edition' => fake()->optional()->numerify('#a edición'),
            'publication_city' => fake()->optional()->city(),
            'publisher' => fake()->optional()->company(),
            'publication_year' => fake()->optional()->numberBetween(1900, 2026),
            'page_count' => fake()->optional()->numberBetween(40, 1200),
            'volume' => null,
            'isbn' => fake()->unique()->numerify('978##########'),
            'observations' => fake()->optional()->paragraph(),
            'dewey_cutter' => fake()->optional()->bothify('###.## ???'),
            'imagen_portada' => null,
        ];
    }
}
