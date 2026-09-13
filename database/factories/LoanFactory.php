<?php

namespace Database\Factories;

use App\Models\Book;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Loan>
 */
class LoanFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $prestamo = fake()->dateTimeBetween('-30 days', 'now');

        return [
            'user_id' => User::factory(),
            'book_id' => Book::factory(),
            'fecha_prestamo' => $prestamo,
            'fecha_devolucion' => fake()->dateTimeBetween($prestamo, '+14 days'),
            'fecha_retorno' => null,
            'estado' => Loan::STATUS_ACTIVO,
        ];
    }
}
