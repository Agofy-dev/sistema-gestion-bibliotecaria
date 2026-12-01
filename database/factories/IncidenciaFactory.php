<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Ejemplar;
use App\Models\Incidencia;
use App\Models\Lectura;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Incidencia>
 */
class IncidenciaFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'lector_id' => Usuario::factory(),
            'registrado_por_id' => Usuario::factory(),
            'ocurrida_en' => now(),
            'descripcion' => $this->faker->sentence(12),
            'observaciones' => null,
            'lectura_id' => null,
            'ejemplar_id' => null,
            'estado' => Incidencia::ESTADO_PENDIENTE,
        ];
    }

    public function pendiente(): static
    {
        return $this->state(fn (array $attributes): array => [
            'estado' => Incidencia::ESTADO_PENDIENTE,
        ]);
    }

    public function sancionada(): static
    {
        return $this->state(fn (array $attributes): array => [
            'estado' => Incidencia::ESTADO_SANCIONADA,
        ]);
    }

    public function sinSancion(): static
    {
        return $this->state(fn (array $attributes): array => [
            'estado' => Incidencia::ESTADO_SIN_SANCION,
        ]);
    }

    public function paraLectura(Lectura $lectura): static
    {
        return $this->state(fn (array $attributes): array => [
            'lector_id' => $lectura->lector_id,
            'lectura_id' => $lectura->id,
            'ejemplar_id' => $lectura->ejemplar_id,
        ]);
    }

    public function paraEjemplar(Ejemplar $ejemplar): static
    {
        return $this->state(fn (array $attributes): array => [
            'ejemplar_id' => $ejemplar->id,
        ]);
    }
}
