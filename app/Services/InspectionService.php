<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Inspection;
use App\Models\Reading;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Inspección física obligatoria (RN-04).
 *
 * `inspect()` crea la inspección original y sella la finalización de la
 * lectura en la misma transacción. `correct()` agrega una inspección que
 * corrige a una original de la misma lectura, una sola vez. El resultado no
 * escribe condición ni disponibilidad en `book_copies`: se derivan.
 */
class InspectionService
{
    /**
     * @throws BusinessRuleException si la lectura ya está finalizada o el resultado no es válido
     */
    public function inspect(Reading $reading, User $inspector, string $result, ?string $observations): Inspection
    {
        $this->assertValidResult($result);
        $this->assertDirectorForRestricted($reading, $inspector);

        if (! $reading->isActive()) {
            throw new BusinessRuleException(
                'result',
                'La lectura ya fue finalizada; registre una corrección sobre la inspección vigente.'
            );
        }

        return DB::transaction(function () use ($reading, $inspector, $result, $observations): Inspection {
            /** @var Reading|null $locked */
            $locked = Reading::query()
                ->whereKey($reading->getKey())
                ->lockForUpdate()
                ->first();

            if ($locked === null || ! $locked->isActive()) {
                throw new BusinessRuleException(
                    'result',
                    'La lectura ya fue finalizada por otra operación.'
                );
            }

            if ($locked->inspections()->exists()) {
                throw new BusinessRuleException(
                    'result',
                    'La lectura ya tiene una inspección registrada.'
                );
            }

            $inspectedAt = now();

            $inspection = Inspection::create([
                'reading_id' => $locked->id,
                'inspected_by_user_id' => $inspector->id,
                'inspected_at' => $inspectedAt,
                'result' => $result,
                'observations' => $observations,
                'corrects_inspection_id' => null,
            ]);

            $locked->update(['finalized_at' => $inspectedAt]);

            activity()
                ->performedOn($locked)
                ->causedBy($inspector)
                ->withProperties([
                    'inspection_id' => $inspection->id,
                    'result' => $result,
                    'observations' => $observations,
                    'inspected_at' => $inspectedAt->toIso8601String(),
                ])
                ->log('Inspección física de devolución registrada (RN-04).');

            return $inspection;
        });
    }

    /**
     * Corrige una inspección original de la misma lectura.
     *
     * @throws BusinessRuleException si la original ya fue corregida, es una corrección o la lectura no está finalizada
     */
    public function correct(Inspection $original, User $inspector, string $result, ?string $observations): Inspection
    {
        $this->assertValidResult($result);

        if ($original->isCorrection()) {
            throw new BusinessRuleException(
                'result',
                'Una corrección no puede corregirse; corrija la inspección original.'
            );
        }

        $reading = $original->reading;

        if ($reading === null) {
            throw new BusinessRuleException('result', 'La inspección no tiene una lectura asociada.');
        }

        if ($reading->isActive()) {
            throw new BusinessRuleException(
                'result',
                'La lectura aún está activa; use la finalización con inspección.'
            );
        }

        $this->assertDirectorForRestricted($reading, $inspector);

        return DB::transaction(function () use ($original, $inspector, $result, $observations, $reading): Inspection {
            /** @var Inspection|null $lockedOriginal */
            $lockedOriginal = Inspection::query()
                ->whereKey($original->getKey())
                ->lockForUpdate()
                ->first();

            if ($lockedOriginal === null) {
                throw new BusinessRuleException('result', 'La inspección original ya no existe.');
            }

            if ($lockedOriginal->corrects_inspection_id !== null) {
                throw new BusinessRuleException(
                    'result',
                    'Una corrección no puede corregirse; corrija la inspección original.'
                );
            }

            if ($lockedOriginal->correction()->exists()) {
                throw new BusinessRuleException(
                    'result',
                    'Esta inspección ya fue corregida; cada original admite una sola corrección.'
                );
            }

            $correction = Inspection::create([
                'reading_id' => $lockedOriginal->reading_id,
                'inspected_by_user_id' => $inspector->id,
                'inspected_at' => now(),
                'result' => $result,
                'observations' => $observations,
                'corrects_inspection_id' => $lockedOriginal->id,
            ]);

            activity()
                ->performedOn($reading)
                ->causedBy($inspector)
                ->withProperties([
                    'inspection_id' => $correction->id,
                    'corrects_inspection_id' => $lockedOriginal->id,
                    'result' => $result,
                    'observations' => $observations,
                ])
                ->log('Corrección de inspección física registrada (RN-04).');

            return $correction;
        });
    }

    private function assertValidResult(string $result): void
    {
        if (! array_key_exists($result, Inspection::RESULTS)) {
            throw new BusinessRuleException(
                'result',
                'El resultado de la inspección debe ser BUENAS_CONDICIONES o CON_DAÑOS.'
            );
        }
    }

    private function assertDirectorForRestricted(Reading $reading, User $inspector): void
    {
        $copy = $reading->bookCopy;

        if ($copy !== null && $copy->is_restricted && ! $inspector->hasRole('director')) {
            abort(403, 'Solo el Director puede inspeccionar ejemplares restringidos (RN-06).');
        }
    }
}
