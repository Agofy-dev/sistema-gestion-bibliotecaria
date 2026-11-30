<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\BookCopy;
use App\Models\Incident;
use App\Models\Reading;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Incident>
 */
class IncidentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'reader_user_id' => User::factory(),
            'registered_by_user_id' => User::factory(),
            'occurred_at' => now(),
            'description' => $this->faker->sentence(12),
            'observations' => null,
            'reading_id' => null,
            'book_copy_id' => null,
            'status' => Incident::STATUS_PENDIENTE,
        ];
    }

    public function pendingIncident(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => Incident::STATUS_PENDIENTE,
        ]);
    }

    public function sanctioned(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => Incident::STATUS_SANCIONADA,
        ]);
    }

    public function withoutSanction(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => Incident::STATUS_SIN_SANCION,
        ]);
    }

    public function forReading(Reading $reading): static
    {
        return $this->state(fn (array $attributes): array => [
            'reader_user_id' => $reading->reader_user_id,
            'reading_id' => $reading->id,
            'book_copy_id' => $reading->book_copy_id,
        ]);
    }

    public function forCopy(BookCopy $copy): static
    {
        return $this->state(fn (array $attributes): array => [
            'book_copy_id' => $copy->id,
        ]);
    }
}
