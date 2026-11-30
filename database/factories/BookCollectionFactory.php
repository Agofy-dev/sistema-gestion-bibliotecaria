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
            'nombre' => fake()->unique()->company(),
            'descripcion' => fake()->optional()->sentence(),
        ];
    }
}
