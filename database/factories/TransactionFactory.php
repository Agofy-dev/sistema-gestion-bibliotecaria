<?php

namespace Database\Factories;

use App\Models\Donor;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Transaction>
 */
class TransactionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $transactionDate = fake()->dateTimeBetween('-30 days', 'now');

        return [
            'user_id' => User::factory(),
            'donor_id' => null,
            'type' => Transaction::TYPE_PRESTAMO,
            'code' => fake()->unique()->bothify('TRX-########'),
            'status' => Transaction::STATUS_ACTIVA,
            'reading_desk' => null,
            'transaction_date' => $transactionDate,
            'due_date' => fake()->dateTimeBetween($transactionDate, '+14 days'),
            'return_date' => null,
        ];
    }

    /**
     * Indicate that the transaction is a donation.
     */
    public function donation(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => Transaction::TYPE_DONACION,
            'donor_id' => Donor::factory(),
        ]);
    }
}
