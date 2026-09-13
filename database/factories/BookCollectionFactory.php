<?php

namespace Database\Factories;

use App\Models\BookCollection;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BookCollection>
 */
class BookCollectionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->company(),
            'code' => fake()->unique()->bothify('COL-####'),
            'status' => true,
            'disable' => false,
        ];
    }

    /**
     * Indicate that the collection is inactive.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => false,
        ]);
    }
}
