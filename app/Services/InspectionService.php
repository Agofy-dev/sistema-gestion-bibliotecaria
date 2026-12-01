<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\ExcepcionReglaNegocio;
use App\Models\Inspection;
use App\Models\Reading;
use App\Models\Usuario;
use Illuminate\Support\Facades\DB;

/**
 * Inspección física obligatoria (RN-04).
 *
 * `inspect()` crea la inspección original y sella la finalización de la
 * lectura en la misma transacción. `correct()` agrega una inspección que
 * corrige a una original de la misma lectura, una sola vez. El resultado no
 * escribe condición ni disponibilidad en `ejemplares`: se derivan.
 */
class InspectionService
{
    /**
     * @throws ExcepcionReglaNegocio si la lectura ya está finalizada o el resultado no es válido
     */
    public function inspect(Reading $reading, Usuario $inspector, string $result, ?string $observaciones): Inspection
    {
        $this->assertValidResult($result);
        $this->assertDirectorForRestricted($reading, $inspector);

        if (! $reading->isActive()) {
            throw new ExcepcionReglaNegocio(
                'resultado',
                'La lectura ya fue finalizada; registre una corrección sobre la inspección vigente.'
            );
        }

        return DB::transaction(function () use ($reading, $inspector, $result, $observaciones): Inspection {
            /** @var Reading|null $locked */
            $locked = Reading::query()
                ->whereKey($reading->getKey())
                ->lockForUpdate()
                ->first();

            if ($locked === null || ! $locked->isActive()) {
                throw new ExcepcionReglaNegocio(
                    'resultado',
                    'La lectura ya fue finalizada por otra operación.'
                );
            }

            if ($locked->inspections()->exists()) {
                throw new ExcepcionReglaNegocio(
                    'resultado',
                    'La lectura ya tiene una inspección registrada.'
                );
            }

            $inspectedAt = now();

            $inspection = Inspection::create([
                'lectura_id' => $locked->id,
                'inspeccionado_por_id' => $inspector->id,
                'inspeccionada_en' => $inspectedAt,
                'resultado' => $result,
                'observaciones' => $observaciones,
                'corrige_inspeccion_id' => null,
            ]);

            $locked->update(['finalizada_en' => $inspectedAt]);

            activity()
                ->performedOn($locked)
                ->causedBy($inspector)
                ->withProperties([
                    'inspection_id' => $inspection->id,
                    'resultado' => $result,
                    'observaciones' => $observaciones,
                    'inspeccionada_en' => $inspectedAt->toIso8601String(),
                ])
                ->log('Inspección física de devolución registrada (RN-04).');

            return $inspection;
        });
    }

    /**
     * Corrige una inspección original de la misma lectura.
     *
     * @throws ExcepcionReglaNegocio si la original ya fue corregida, es una corrección o la lectura no está finalizada
     */
    public function correct(Inspection $original, Usuario $inspector, string $result, ?string $observaciones): Inspection
    {
        $this->assertValidResult($result);

        if ($original->isCorrection()) {
            throw new ExcepcionReglaNegocio(
                'resultado',
                'Una corrección no puede corregirse; corrija la inspección original.'
            );
        }

        $reading = $original->reading;

        if ($reading === null) {
            throw new ExcepcionReglaNegocio('resultado', 'La inspección no tiene una lectura asociada.');
        }

        if ($reading->isActive()) {
            throw new ExcepcionReglaNegocio(
                'resultado',
                'La lectura aún está activa; use la finalización con inspección.'
            );
        }

        $this->assertDirectorForRestricted($reading, $inspector);

        return DB::transaction(function () use ($original, $inspector, $result, $observaciones, $reading): Inspection {
            /** @var Inspection|null $lockedOriginal */
            $lockedOriginal = Inspection::query()
                ->whereKey($original->getKey())
                ->lockForUpdate()
                ->first();

            if ($lockedOriginal === null) {
                throw new ExcepcionReglaNegocio('resultado', 'La inspección original ya no existe.');
            }

            if ($lockedOriginal->corrige_inspeccion_id !== null) {
                throw new ExcepcionReglaNegocio(
                    'resultado',
                    'Una corrección no puede corregirse; corrija la inspección original.'
                );
            }

            if ($lockedOriginal->correction()->exists()) {
                throw new ExcepcionReglaNegocio(
                    'resultado',
                    'Esta inspección ya fue corregida; cada original admite una sola corrección.'
                );
            }

            $correction = Inspection::create([
                'lectura_id' => $lockedOriginal->lectura_id,
                'inspeccionado_por_id' => $inspector->id,
                'inspeccionada_en' => now(),
                'resultado' => $result,
                'observaciones' => $observaciones,
                'corrige_inspeccion_id' => $lockedOriginal->id,
            ]);

            activity()
                ->performedOn($reading)
                ->causedBy($inspector)
                ->withProperties([
                    'inspection_id' => $correction->id,
                    'corrige_inspeccion_id' => $lockedOriginal->id,
                    'resultado' => $result,
                    'observaciones' => $observaciones,
                ])
                ->log('Corrección de inspección física registrada (RN-04).');

            return $correction;
        });
    }

    private function assertValidResult(string $result): void
    {
        if (! array_key_exists($result, Inspection::RESULTS)) {
            throw new ExcepcionReglaNegocio(
                'resultado',
                'El resultado de la inspección debe ser BUENAS_CONDICIONES o CON_DAÑOS.'
            );
        }
    }

    private function assertDirectorForRestricted(Reading $reading, Usuario $inspector): void
    {
        $ejemplar = $reading->ejemplar;

        if ($ejemplar !== null && $ejemplar->es_restringido && ! $inspector->tieneRol('director')) {
            abort(403, 'Solo el Director puede inspeccionar ejemplares restringidos (RN-06).');
        }
    }
}
