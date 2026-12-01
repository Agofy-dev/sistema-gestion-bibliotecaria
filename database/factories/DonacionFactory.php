<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Donacion;
use App\Models\Donante;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Donacion>
 */
class DonacionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'donante_id' => Donante::factory(),
            'registrado_por_id' => Usuario::factory(),
            'tipo_donacion' => Donacion::TIPO_BIBLIOGRAFICA,
            'recibida_en' => now(),
            'descripcion' => fake()->sentence(),
            'observaciones' => null,
            'monto' => null,
            'moneda' => null,
            'estado' => Donacion::ESTADO_RECIBIDA,
            'decidido_por_id' => null,
            'decidida_en' => null,
            'observaciones_decision' => null,
        ];
    }

    public function recibida(): static
    {
        return $this->state(fn (array $attributes): array => [
            'estado' => Donacion::ESTADO_RECIBIDA,
            'decidido_por_id' => null,
            'decidida_en' => null,
            'observaciones_decision' => null,
        ]);
    }

    public function aceptada(): static
    {
        return $this->state(fn (array $attributes): array => [
            'estado' => Donacion::ESTADO_ACEPTADA,
            'decidido_por_id' => Usuario::factory(),
            'decidida_en' => now(),
        ]);
    }

    public function rechazada(): static
    {
        return $this->state(fn (array $attributes): array => [
            'estado' => Donacion::ESTADO_RECHAZADA,
            'decidido_por_id' => Usuario::factory(),
            'decidida_en' => now(),
            'observaciones_decision' => 'No cumple con los criterios institucionales.',
        ]);
    }

    public function monetaria(): static
    {
        return $this->state(fn (array $attributes): array => [
            'tipo_donacion' => Donacion::TIPO_MONETARIA,
            'descripcion' => 'Aporte monetario para la biblioteca.',
            'monto' => fake()->randomFloat(2, 10, 5000),
            'moneda' => Donacion::MONEDA_BOLIVARES,
        ]);
    }
}
