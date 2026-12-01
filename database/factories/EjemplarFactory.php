<?php

namespace Database\Factories;

use App\Models\Donacion;
use App\Models\Ejemplar;
use App\Models\Libro;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Ejemplar>
 */
class EjemplarFactory extends Factory
{
    /**
     * Define el estado predeterminado del modelo.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'libro_id' => Libro::factory(),
            'es_restringido' => false,
            'estado_operativo' => Ejemplar::ESTADO_ACTIVO,
            'codigo_barras' => fake()->unique()->bothify('BC-########'),
        ];
    }

    /**
     * Indica que el ejemplar ingresó por una donación.
     */
    public function desdeDonacion(Donacion $donacion): static
    {
        return $this->state(fn (array $attributes): array => [
            'donacion_id' => $donacion->id,
        ]);
    }

    /**
     * Indica que el ejemplar es restringido (patrimonial).
     */
    public function restringido(): static
    {
        return $this->state(fn (array $attributes) => [
            'es_restringido' => true,
        ]);
    }

    /**
     * Indica que el ejemplar se perdió.
     */
    public function perdido(): static
    {
        return $this->state(fn (array $attributes) => [
            'estado_operativo' => Ejemplar::ESTADO_PERDIDO,
        ]);
    }

    /**
     * Indica que el ejemplar fue dado de baja.
     */
    public function deBaja(): static
    {
        return $this->state(fn (array $attributes) => [
            'estado_operativo' => Ejemplar::ESTADO_DE_BAJA,
        ]);
    }
}
