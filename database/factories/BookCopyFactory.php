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
            'book_id' => Book::factory(),
            'is_restricted' => false,
            'operational_status' => BookCopy::STATUS_ACTIVO,
            'barcode' => fake()->unique()->bothify('BC-########'),
        ];
    }

    /**
     * Indicate that the copy entered through a donation.
     */
    public function fromDonation(Donation $donation): static
    {
        return $this->state(fn (array $attributes): array => [
            'donation_id' => $donation->id,
        ]);
    }

    /**
     * Indicate that the copy is restricted (patrimonial).
     */
    public function restricted(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_restricted' => true,
        ]);
    }

    /**
     * Indicate that the copy was lost.
     */
    public function lost(): static
    {
        return $this->state(fn (array $attributes) => [
            'operational_status' => BookCopy::STATUS_PERDIDO,
        ]);
    }

    /**
     * Indicate that the copy was retired.
     */
    public function retired(): static
    {
        return $this->state(fn (array $attributes) => [
            'operational_status' => BookCopy::STATUS_DE_BAJA,
        ]);
    }
}
