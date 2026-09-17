<?php

namespace Database\Factories;

use App\Models\Fine;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Fine>
 */
class FineFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'transaction_id' => null,
            'transaction_detail_id' => null,
            'book_copy_id' => null,
            'tipo' => Fine::TYPE_MONETARY,
            'monto' => fake()->randomFloat(2, 5, 500),
            'motivo' => fake()->sentence(8),
            'dias_suspension' => null,
            'suspension_hasta' => null,
            'status' => Fine::STATUS_PENDING,
            'fecha_pago' => null,
            'pagada' => false,
            'created_by' => null,
            'loan_id' => null,
        ];
    }

    public function monetaria(): static
    {
        return $this->state(fn () => [
            'tipo' => Fine::TYPE_MONETARY,
            'monto' => fake()->randomFloat(2, 5, 500),
            'dias_suspension' => null,
            'suspension_hasta' => null,
        ]);
    }

    public function suspensionTemporal(int $dias = 15): static
    {
        return $this->state(fn () => [
            'tipo' => Fine::TYPE_TEMPORARY_SUSPENSION,
            'monto' => null,
            'dias_suspension' => $dias,
            'suspension_hasta' => now()->addDays($dias),
            'status' => Fine::STATUS_ACTIVE,
        ]);
    }

    public function suspensionPermanente(): static
    {
        return $this->state(fn () => [
            'tipo' => Fine::TYPE_PERMANENT_SUSPENSION,
            'monto' => null,
            'dias_suspension' => null,
            'suspension_hasta' => null,
            'status' => Fine::STATUS_ACTIVE,
        ]);
    }

    public function pendiente(): static
    {
        return $this->state(fn () => [
            'status' => Fine::STATUS_PENDING,
            'fecha_pago' => null,
            'pagada' => false,
        ]);
    }

    public function pagada(): static
    {
        return $this->state(fn () => [
            'status' => Fine::STATUS_PAID,
            'fecha_pago' => now(),
            'pagada' => true,
        ]);
    }

    public function condonada(): static
    {
        return $this->state(fn () => [
            'status' => Fine::STATUS_WAIVED,
            'fecha_pago' => null,
            'pagada' => false,
        ]);
    }

    public function activa(): static
    {
        return $this->state(fn () => [
            'status' => Fine::STATUS_ACTIVE,
        ]);
    }

    public function cumplida(): static
    {
        return $this->state(fn () => [
            'status' => Fine::STATUS_FULFILLED,
            'fecha_pago' => null,
            'pagada' => false,
        ]);
    }

    public function forUser(User $user): static
    {
        return $this->state(fn () => [
            'user_id' => $user->id,
        ]);
    }
}
