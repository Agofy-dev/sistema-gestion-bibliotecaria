<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Ejemplar;
use App\Models\Libro;
use App\Models\SolicitudLectura;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SolicitudLectura>
 */
class SolicitudLecturaFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'lector_id' => Usuario::factory(),
            'libro_id' => Libro::factory(),
            'ejemplar_id' => function (array $attributes): int {
                return Ejemplar::factory()->create(['libro_id' => $attributes['libro_id']])->id;
            },
            'estado' => SolicitudLectura::ESTADO_EN_REVISION,
            'motivo_rechazo' => null,
            'revisado_por_id' => null,
            'revisada_en' => null,
            'entregada_en' => null,
            'lectura_id' => null,
        ];
    }

    public function paraLector(Usuario $lector): static
    {
        return $this->state(fn (array $attributes): array => [
            'lector_id' => $lector->id,
        ]);
    }

    /**
     * Vincula la solicitud a un ejemplar concreto y a su libro.
     */
    public function paraEjemplar(Ejemplar $ejemplar): static
    {
        return $this->state(fn (array $attributes): array => [
            'libro_id' => $ejemplar->libro_id,
            'ejemplar_id' => $ejemplar->id,
        ]);
    }

    public function enRevision(): static
    {
        return $this->state(fn (array $attributes): array => [
            'estado' => SolicitudLectura::ESTADO_EN_REVISION,
            'motivo_rechazo' => null,
            'revisado_por_id' => null,
            'revisada_en' => null,
        ]);
    }

    public function aprobada(?Usuario $revisor = null): static
    {
        return $this->state(fn (array $attributes): array => [
            'estado' => SolicitudLectura::ESTADO_APROBADA,
            'motivo_rechazo' => null,
            'revisado_por_id' => $revisor?->id ?? Usuario::factory(),
            'revisada_en' => now(),
        ]);
    }

    public function rechazada(string $motivo = 'Ejemplar no disponible.'): static
    {
        return $this->state(fn (array $attributes): array => [
            'estado' => SolicitudLectura::ESTADO_RECHAZADA,
            'motivo_rechazo' => $motivo,
            'revisado_por_id' => Usuario::factory(),
            'revisada_en' => now(),
        ]);
    }
}
