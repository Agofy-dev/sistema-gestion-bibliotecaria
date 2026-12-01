<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Incident;
use App\Models\Sanction;
use App\Models\SanctionRule;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Sanction>
 */
class SanctionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'incidencia_id' => Incident::factory()->sanctioned(),
            'regla_sancion_id' => SanctionRule::factory(),
            'decidido_por_id' => Usuario::factory(),
            'aplicada_en' => now(),
            'estado' => Sanction::STATUS_VIGENTE,
            'vence_en' => null,
            'cerrada_en' => null,
            'cerrado_por_id' => null,
            'conducta_instantanea' => 'Conducta de prueba',
            'gravedad_instantanea' => SanctionRule::SEVERITY_BAJO,
            'medida_instantanea' => SanctionRule::MEASURE_AMONESTACION,
            'dias_duracion_instantanea' => null,
        ];
    }

    public function activeSanction(): static
    {
        return $this->state(fn (array $attributes): array => [
            'estado' => Sanction::STATUS_VIGENTE,
            'cerrada_en' => null,
            'cerrado_por_id' => null,
        ]);
    }

    public function closedSanction(string $status = Sanction::STATUS_CUMPLIDA): static
    {
        return $this->state(fn (array $attributes): array => [
            'estado' => $status,
            'cerrada_en' => now(),
            'cerrado_por_id' => Usuario::factory(),
        ]);
    }

    public function lifted(): static
    {
        return $this->closedSanction(Sanction::STATUS_LEVANTADA);
    }

    public function forIncident(Incident $incident): static
    {
        return $this->state(fn (array $attributes): array => [
            'incidencia_id' => $incident->id,
        ]);
    }

    public function fromRule(SanctionRule $rule): static
    {
        return $this->state(fn (array $attributes): array => [
            'regla_sancion_id' => $rule->id,
            'conducta_instantanea' => $rule->conducta,
            'gravedad_instantanea' => $rule->gravedad,
            'medida_instantanea' => $rule->tipo_medida,
            'dias_duracion_instantanea' => $rule->dias_duracion,
        ]);
    }
}
