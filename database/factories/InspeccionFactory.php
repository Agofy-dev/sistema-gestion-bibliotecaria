<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Inspeccion;
use App\Models\Lectura;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Inspeccion>
 */
class InspeccionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'lectura_id' => Lectura::factory(),
            'inspeccionado_por_id' => Usuario::factory(),
            'inspeccionada_en' => now(),
            'resultado' => Inspeccion::RESULTADO_BUENAS_CONDICIONES,
            'observaciones' => null,
            'corrige_inspeccion_id' => null,
        ];
    }

    public function conDanios(): static
    {
        return $this->state(fn (array $attributes): array => [
            'resultado' => Inspeccion::RESULTADO_CON_DANOS,
            'observaciones' => 'Se detectaron daños durante la inspección.',
        ]);
    }

    public function corrigiendo(Inspeccion $original): static
    {
        return $this->state(fn (array $attributes): array => [
            'lectura_id' => $original->lectura_id,
            'corrige_inspeccion_id' => $original->id,
        ]);
    }
}
