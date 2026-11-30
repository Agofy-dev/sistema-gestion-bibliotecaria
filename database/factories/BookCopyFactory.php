<?php

namespace Database\Factories;

use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Donation;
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
            'libro_id' => Book::factory(),
            'es_restringido' => false,
            'estado_operativo' => BookCopy::STATUS_ACTIVO,
            'codigo_barras' => fake()->unique()->bothify('BC-########'),
        ];
    }

    /**
     * Indicate that the copy entered through a donation.
     */
    public function fromDonation(Donation $donation): static
    {
        return $this->state(fn (array $attributes): array => [
            'donacion_id' => $donation->id,
        ]);
    }

    /**
     * Indicate that the copy is restricted (patrimonial).
     */
    public function restricted(): static
    {
        return $this->state(fn (array $attributes) => [
            'es_restringido' => true,
        ]);
    }

    /**
     * Indicate that the copy was lost.
     */
    public function lost(): static
    {
        return $this->state(fn (array $attributes) => [
            'estado_operativo' => BookCopy::STATUS_PERDIDO,
        ]);
    }

    /**
     * Indicate that the copy was retired.
     */
    public function retired(): static
    {
        return $this->state(fn (array $attributes) => [
            'estado_operativo' => BookCopy::STATUS_DE_BAJA,
        ]);
    }
}
