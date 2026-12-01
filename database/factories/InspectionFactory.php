<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Inspection;
use App\Models\Reading;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Inspection>
 */
class InspectionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'lectura_id' => Reading::factory(),
            'inspeccionado_por_id' => Usuario::factory(),
            'inspeccionada_en' => now(),
            'resultado' => Inspection::RESULT_BUENAS_CONDICIONES,
            'observaciones' => null,
            'corrige_inspeccion_id' => null,
        ];
    }

    public function withDamage(): static
    {
        return $this->state(fn (array $attributes): array => [
            'resultado' => Inspection::RESULT_CON_DANOS,
            'observaciones' => 'Se detectaron daños durante la inspección.',
        ]);
    }

    public function correcting(Inspection $original): static
    {
        return $this->state(fn (array $attributes): array => [
            'lectura_id' => $original->lectura_id,
            'corrige_inspeccion_id' => $original->id,
        ]);
    }
}
