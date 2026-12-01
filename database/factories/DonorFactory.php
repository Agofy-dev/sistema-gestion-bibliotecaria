<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Donor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Donor>
 */
class DonorFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'donor_type' => Donor::TYPE_PERSONA_NATURAL,
            'name' => fake()->unique()->name(),
            'phone' => fake()->optional()->numerify('04##-###-##-##'),
            'email' => fake()->optional()->safeEmail(),
        ];
    }

    public function juridica(): static
    {
        return $this->state(fn (array $attributes): array => [
            'donor_type' => Donor::TYPE_PERSONA_JURIDICA,
        ]);
    }

    public function natural(): static
    {
        return $this->state(fn (array $attributes): array => [
            'donor_type' => Donor::TYPE_PERSONA_NATURAL,
        ]);
    }
}
