<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Ejemplar;
use App\Models\Reading;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Reading>
 */
class ReadingFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'lector_id' => Usuario::factory(),
            'ejemplar_id' => Ejemplar::factory(),
            'registrado_por_id' => Usuario::factory(),
            'iniciada_en' => now(),
            'finalizada_en' => null,
        ];
    }

    public function finalized(): static
    {
        return $this->state(fn (array $attributes): array => [
            'finalizada_en' => now(),
        ]);
    }

    public function forReader(Usuario $reader): static
    {
        return $this->state(fn (array $attributes): array => [
            'lector_id' => $reader->id,
        ]);
    }

    public function forCopy(Ejemplar $ejemplar): static
    {
        return $this->state(fn (array $attributes): array => [
            'ejemplar_id' => $ejemplar->id,
        ]);
    }
}
