<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Ejemplar;
use App\Models\Incident;
use App\Models\Lectura;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Incident>
 */
class IncidentFactory extends Factory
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
            'estado' => Incident::STATUS_PENDIENTE,
        ];
    }

    public function pendingIncident(): static
    {
        return $this->state(fn (array $attributes): array => [
            'estado' => Incident::STATUS_PENDIENTE,
        ]);
    }

    public function sanctioned(): static
    {
        return $this->state(fn (array $attributes): array => [
            'estado' => Incident::STATUS_SANCIONADA,
        ]);
    }

    public function withoutSanction(): static
    {
        return $this->state(fn (array $attributes): array => [
            'estado' => Incident::STATUS_SIN_SANCION,
        ]);
    }

    public function forReading(Lectura $reading): static
    {
        return $this->state(fn (array $attributes): array => [
            'lector_id' => $reading->lector_id,
            'lectura_id' => $reading->id,
            'ejemplar_id' => $reading->ejemplar_id,
        ]);
    }

    public function forCopy(Ejemplar $ejemplar): static
    {
        return $this->state(fn (array $attributes): array => [
            'ejemplar_id' => $ejemplar->id,
        ]);
    }
}
