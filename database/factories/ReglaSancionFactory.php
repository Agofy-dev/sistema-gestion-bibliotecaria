<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Permiso;
use App\Models\ReglaSancion;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ReglaSancion>
 */
class ReglaSancionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'conducta' => $this->faker->unique()->sentence(4),
            'gravedad' => ReglaSancion::GRAVEDAD_BAJA,
            'tipo_medida' => ReglaSancion::MEDIDA_AMONESTACION,
            'dias_duracion' => null,
            'activa' => true,
        ];
    }

    public function suspension(int $dias = 30): static
    {
        return $this->state(fn (array $attributes): array => [
            'gravedad' => ReglaSancion::GRAVEDAD_ALTA,
            'tipo_medida' => ReglaSancion::MEDIDA_SUSPENSION_TEMPORAL,
            'dias_duracion' => $dias,
        ]);
    }

    public function inactiva(): static
    {
        return $this->state(fn (array $attributes): array => [
            'activa' => false,
        ]);
    }

    public function restringiendo(Permiso ...$permisos): static
    {
        return $this->afterCreating(function (ReglaSancion $regla) use ($permisos): void {
            $regla->permisos()->sync(array_map(
                static fn (Permiso $permiso): int => $permiso->id,
                $permisos
            ));
        });
    }
}
