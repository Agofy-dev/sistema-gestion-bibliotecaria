<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Donante;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Donante>
 */
class DonanteFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tipo_donante' => Donante::TIPO_PERSONA_NATURAL,
            'nombre' => fake()->unique()->name(),
            'telefono' => fake()->optional()->numerify('04##-###-##-##'),
            'correo' => fake()->optional()->safeEmail(),
        ];
    }

    public function juridica(): static
    {
        return $this->state(fn (array $attributes): array => [
            'tipo_donante' => Donante::TIPO_PERSONA_JURIDICA,
        ]);
    }

    public function natural(): static
    {
        return $this->state(fn (array $attributes): array => [
            'tipo_donante' => Donante::TIPO_PERSONA_NATURAL,
        ]);
    }
}
