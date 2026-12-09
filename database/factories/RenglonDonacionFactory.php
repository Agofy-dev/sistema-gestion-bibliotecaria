<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Donacion;
use App\Models\RenglonDonacion;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RenglonDonacion>
 */
class RenglonDonacionFactory extends Factory
{
    protected $model = RenglonDonacion::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'donacion_id' => Donacion::factory(),
            'tipo' => RenglonDonacion::TIPO_BIBLIOGRAFICA,
            'descripcion' => fake()->sentence(3),
            'autor' => fake()->name(),
            'cantidad' => 1,
            'monto' => null,
            'moneda' => null,
        ];
    }

    public function bibliografico(): static
    {
        return $this->state(fn (array $attributes): array => [
            'tipo' => RenglonDonacion::TIPO_BIBLIOGRAFICA,
            'autor' => fake()->name(),
            'cantidad' => 1,
            'monto' => null,
            'moneda' => null,
        ]);
    }

    public function articulo(): static
    {
        return $this->state(fn (array $attributes): array => [
            'tipo' => RenglonDonacion::TIPO_ARTICULOS,
            'autor' => null,
            'cantidad' => 1,
            'monto' => null,
            'moneda' => null,
        ]);
    }

    public function monetario(): static
    {
        return $this->state(fn (array $attributes): array => [
            'tipo' => RenglonDonacion::TIPO_MONETARIA,
            'descripcion' => 'Aporte monetario.',
            'autor' => null,
            'cantidad' => null,
            'monto' => fake()->randomFloat(2, 10, 5000),
            'moneda' => Donacion::MONEDA_BOLIVARES,
        ]);
    }
}
