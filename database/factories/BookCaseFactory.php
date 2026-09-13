<?php

namespace Database\Factories;

use App\Models\BookCase;
use App\Models\Location;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BookCase>
 */
class BookCaseFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'location_id' => Location::factory(),
            'name' => fake()->unique()->bothify('Estante ?-##'),
            'code' => fake()->bothify('BC-####'),
            'type' => fake()->word(),
            'status' => true,
            'disable' => false,
        ];
    }

    /**
     * Indicate that the book case is inactive.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => false,
        ]);
    }
}
