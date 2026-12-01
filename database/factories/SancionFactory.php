<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Incidencia;
use App\Models\ReglaSancion;
use App\Models\Sancion;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Sancion>
 */
class SancionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'incidencia_id' => Incidencia::factory()->sancionada(),
            'regla_sancion_id' => ReglaSancion::factory(),
            'decidido_por_id' => Usuario::factory(),
            'aplicada_en' => now(),
            'estado' => Sancion::ESTADO_VIGENTE,
            'vence_en' => null,
            'cerrada_en' => null,
            'cerrado_por_id' => null,
            'conducta_instantanea' => 'Conducta de prueba',
            'gravedad_instantanea' => ReglaSancion::GRAVEDAD_BAJA,
            'medida_instantanea' => ReglaSancion::MEDIDA_AMONESTACION,
            'dias_duracion_instantanea' => null,
        ];
    }

    public function vigente(): static
    {
        return $this->state(fn (array $attributes): array => [
            'estado' => Sancion::ESTADO_VIGENTE,
            'cerrada_en' => null,
            'cerrado_por_id' => null,
        ]);
    }

    public function cerrada(string $estado = Sancion::ESTADO_CUMPLIDA): static
    {
        return $this->state(fn (array $attributes): array => [
            'estado' => $estado,
            'cerrada_en' => now(),
            'cerrado_por_id' => Usuario::factory(),
        ]);
    }

    public function levantada(): static
    {
        return $this->cerrada(Sancion::ESTADO_LEVANTADA);
    }

    public function paraIncidencia(Incidencia $incidencia): static
    {
        return $this->state(fn (array $attributes): array => [
            'incidencia_id' => $incidencia->id,
        ]);
    }

    public function desdeRegla(ReglaSancion $regla): static
    {
        return $this->state(fn (array $attributes): array => [
            'regla_sancion_id' => $regla->id,
            'conducta_instantanea' => $regla->conducta,
            'gravedad_instantanea' => $regla->gravedad,
            'medida_instantanea' => $regla->tipo_medida,
            'dias_duracion_instantanea' => $regla->dias_duracion,
        ]);
    }
}
