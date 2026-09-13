<?php

namespace Database\Factories;

use App\Models\Fine;
use App\Models\Loan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Fine>
 */
class FineFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'loan_id' => Loan::factory(),
            'monto' => fake()->randomFloat(2, 5, 200),
            'motivo' => fake()->sentence(6),
            'pagada' => false,
            'fecha_pago' => null,
        ];
    }
}
