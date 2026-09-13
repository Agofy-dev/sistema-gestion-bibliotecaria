<?php

namespace Database\Factories;

use App\Models\Book;
use App\Models\BookCase;
use App\Models\BookCopy;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BookCopy>
 */
class BookCopyFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'book_id' => Book::factory(),
            'book_case_id' => BookCase::factory(),
            'cota' => fake()->bothify('R ###.## ???'),
            'barcode' => fake()->unique()->bothify('BC-########'),
            'shelf_level' => fake()->bothify('N#'),
            'condition' => fake()->randomElement(['nuevo', 'bueno', 'regular', 'deteriorado']),
            'status' => true,
            'disable' => false,
        ];
    }

    /**
     * Indicate that the book copy is inactive.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => false,
        ]);
    }
}
