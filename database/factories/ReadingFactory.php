<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\BookCopy;
use App\Models\Reading;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Reading>
 */
class ReadingFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'reader_user_id' => User::factory(),
            'book_copy_id' => BookCopy::factory(),
            'registered_by_user_id' => User::factory(),
            'started_at' => now(),
            'finalized_at' => null,
        ];
    }

    public function finalized(): static
    {
        return $this->state(fn (array $attributes): array => [
            'finalized_at' => now(),
        ]);
    }

    public function forReader(User $reader): static
    {
        return $this->state(fn (array $attributes): array => [
            'reader_user_id' => $reader->id,
        ]);
    }

    public function forCopy(BookCopy $copy): static
    {
        return $this->state(fn (array $attributes): array => [
            'book_copy_id' => $copy->id,
        ]);
    }
}
