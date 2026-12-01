<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Donation;
use App\Models\Donor;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Donation>
 */
class DonationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'donor_id' => Donor::factory(),
            'registered_by_user_id' => User::factory(),
            'donation_type' => Donation::TYPE_BIBLIOGRAFICA,
            'received_at' => now(),
            'description' => fake()->sentence(),
            'observations' => null,
            'amount' => null,
            'currency' => null,
            'status' => Donation::STATUS_RECIBIDA,
            'decided_by_user_id' => null,
            'decided_at' => null,
            'decision_observations' => null,
        ];
    }

    public function received(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => Donation::STATUS_RECIBIDA,
            'decided_by_user_id' => null,
            'decided_at' => null,
            'decision_observations' => null,
        ]);
    }

    public function accepted(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => Donation::STATUS_ACEPTADA,
            'decided_by_user_id' => User::factory(),
            'decided_at' => now(),
        ]);
    }

    public function rejected(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => Donation::STATUS_RECHAZADA,
            'decided_by_user_id' => User::factory(),
            'decided_at' => now(),
            'decision_observations' => 'No cumple con los criterios institucionales.',
        ]);
    }

    public function monetary(): static
    {
        return $this->state(fn (array $attributes): array => [
            'donation_type' => Donation::TYPE_MONETARIA,
            'description' => 'Aporte monetario para la biblioteca.',
            'amount' => fake()->randomFloat(2, 10, 5000),
            'currency' => Donation::CURRENCY_BOLIVARES,
        ]);
    }
}
