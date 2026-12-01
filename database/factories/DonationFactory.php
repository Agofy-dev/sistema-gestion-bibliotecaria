<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Donation;
use App\Models\Donor;
use App\Models\Usuario;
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
            'donante_id' => Donor::factory(),
            'registrado_por_id' => Usuario::factory(),
            'tipo_donacion' => Donation::TYPE_BIBLIOGRAFICA,
            'recibida_en' => now(),
            'descripcion' => fake()->sentence(),
            'observaciones' => null,
            'monto' => null,
            'moneda' => null,
            'estado' => Donation::STATUS_RECIBIDA,
            'decidido_por_id' => null,
            'decidida_en' => null,
            'observaciones_decision' => null,
        ];
    }

    public function received(): static
    {
        return $this->state(fn (array $attributes): array => [
            'estado' => Donation::STATUS_RECIBIDA,
            'decidido_por_id' => null,
            'decidida_en' => null,
            'observaciones_decision' => null,
        ]);
    }

    public function accepted(): static
    {
        return $this->state(fn (array $attributes): array => [
            'estado' => Donation::STATUS_ACEPTADA,
            'decidido_por_id' => Usuario::factory(),
            'decidida_en' => now(),
        ]);
    }

    public function rejected(): static
    {
        return $this->state(fn (array $attributes): array => [
            'estado' => Donation::STATUS_RECHAZADA,
            'decidido_por_id' => Usuario::factory(),
            'decidida_en' => now(),
            'observaciones_decision' => 'No cumple con los criterios institucionales.',
        ]);
    }

    public function monetary(): static
    {
        return $this->state(fn (array $attributes): array => [
            'tipo_donacion' => Donation::TYPE_MONETARIA,
            'descripcion' => 'Aporte monetario para la biblioteca.',
            'monto' => fake()->randomFloat(2, 10, 5000),
            'moneda' => Donation::CURRENCY_BOLIVARES,
        ]);
    }
}
