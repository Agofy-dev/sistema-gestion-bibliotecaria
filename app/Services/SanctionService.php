<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\ExcepcionReglaNegocio;
use App\Models\Incident;
use App\Models\Sanction;
use App\Models\SanctionRule;
use App\Models\Usuario;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Aplicación, cierre y expiración de sanciones (RF-20, RN-10).
 *
 * `apply()` copia la fotografía de la regla y sus permisos restringidos; a
 * partir de ahí la sanción es inmutable aunque la regla cambie. `close()` solo
 * sella el cierre manual; la suspensión temporal vence sola por
 * `vence_en` y queda `CUMPLIDA` sin `cerrada_en`.
 */
class SanctionService
{
    /**
     * Aplica una regla activa a una incidencia pendiente.
     *
     * @throws ExcepcionReglaNegocio si la incidencia no es sancionable o la regla está inactiva
     */
    public function apply(Incident $incident, SanctionRule $rule, Usuario $director): Sanction
    {
        return DB::transaction(function () use ($incident, $rule, $director): Sanction {
            /** @var Incident|null $locked */
            $locked = Incident::query()
                ->whereKey($incident->getKey())
                ->lockForUpdate()
                ->first();

            if ($locked === null) {
                throw new ExcepcionReglaNegocio('incidencia_id', 'La incidencia ya no existe.');
            }

            if (! $locked->isPending()) {
                throw new ExcepcionReglaNegocio(
                    'incidencia_id',
                    'Solo una incidencia pendiente puede sancionarse.'
                );
            }

            if ($locked->sanction()->exists()) {
                throw new ExcepcionReglaNegocio(
                    'incidencia_id',
                    'La incidencia ya tiene una sanción registrada.'
                );
            }

            /** @var SanctionRule|null $lockedRule */
            $lockedRule = SanctionRule::query()
                ->whereKey($rule->getKey())
                ->lockForUpdate()
                ->first();

            if ($lockedRule === null) {
                throw new ExcepcionReglaNegocio('regla_sancion_id', 'La regla seleccionada ya no existe.');
            }

            if (! $lockedRule->isActive()) {
                throw new ExcepcionReglaNegocio(
                    'regla_sancion_id',
                    'La regla seleccionada está deshabilitada y no puede aplicarse.'
                );
            }

            $appliedAt = now();
            $expiresAt = $lockedRule->tipo_medida === SanctionRule::MEASURE_SUSPENSION_TEMPORAL
                ? $appliedAt->copy()->addDays((int) $lockedRule->dias_duracion)
                : null;

            $sanction = Sanction::create([
                'incidencia_id' => $locked->id,
                'regla_sancion_id' => $lockedRule->id,
                'decidido_por_id' => $director->id,
                'aplicada_en' => $appliedAt,
                'estado' => Sanction::STATUS_VIGENTE,
                'vence_en' => $expiresAt,
                'cerrada_en' => null,
                'cerrado_por_id' => null,
                'conducta_instantanea' => $lockedRule->conducta,
                'gravedad_instantanea' => $lockedRule->gravedad,
                'medida_instantanea' => $lockedRule->tipo_medida,
                'dias_duracion_instantanea' => $lockedRule->dias_duracion,
            ]);

            // Copia de los permisos restringidos vigentes de la regla.
            $permissionIds = $lockedRule->permissions()->pluck('permisos.id')->all();
            $sanction->permissions()->sync($permissionIds);

            $locked->update(['estado' => Incident::STATUS_SANCIONADA]);

            activity()
                ->performedOn($sanction)
                ->causedBy($director)
                ->withProperties([
                    'incidencia_id' => $locked->id,
                    'regla_sancion_id' => $lockedRule->id,
                    'conducta' => $sanction->conducta_instantanea,
                    'gravedad' => $sanction->gravedad_instantanea,
                    'medida' => $sanction->medida_instantanea,
                    'dias_duracion' => $sanction->dias_duracion_instantanea,
                    'vence_en' => $expiresAt?->toIso8601String(),
                    'restricted_permissions' => $lockedRule->permissions()->pluck('codigo')->all(),
                ])
                ->log('Sanción aplicada por el Director (RF-20).');

            return $sanction->load('permissions');
        });
    }

    /**
     * Cierra manualmente una sanción vigente.
     *
     * @throws ExcepcionReglaNegocio si la sanción no está vigente o el cierre no corresponde a la medida
     */
    public function close(Sanction $sanction, Usuario $director, string $outcome): Sanction
    {
        if (! in_array($outcome, [Sanction::STATUS_LEVANTADA, Sanction::STATUS_CUMPLIDA], true)) {
            throw new ExcepcionReglaNegocio(
                'outcome',
                'El cierre debe ser LEVANTADA o CUMPLIDA.'
            );
        }

        return DB::transaction(function () use ($sanction, $director, $outcome): Sanction {
            /** @var Sanction|null $locked */
            $locked = Sanction::query()
                ->whereKey($sanction->getKey())
                ->lockForUpdate()
                ->first();

            if ($locked === null) {
                throw new ExcepcionReglaNegocio('outcome', 'La sanción ya no existe.');
            }

            if (! $locked->isActive()) {
                throw new ExcepcionReglaNegocio('outcome', 'Solo una sanción vigente puede cerrarse.');
            }

            if ($outcome === Sanction::STATUS_CUMPLIDA
                && $locked->medida_instantanea === SanctionRule::MEASURE_BLOQUEO_DEFINITIVO) {
                throw new ExcepcionReglaNegocio(
                    'outcome',
                    'El bloqueo definitivo solo puede terminar mediante LEVANTADA.'
                );
            }

            $closedAt = now();

            $locked->update([
                'estado' => $outcome,
                'cerrada_en' => $closedAt,
                'cerrado_por_id' => $director->id,
            ]);

            activity()
                ->performedOn($locked)
                ->causedBy($director)
                ->withProperties([
                    'outcome' => $outcome,
                    'cerrada_en' => $closedAt->toIso8601String(),
                ])
                ->log('Sanción cerrada manualmente por el Director (RF-20).');

            return $locked->refresh();
        });
    }

    /**
     * Marca `CUMPLIDA` las suspensiones temporales vencidas, sin cierre manual.
     *
     * @return int número de sanciones actualizadas
     */
    public function expireOverdue(?Carbon $now = null): int
    {
        $now ??= now();

        $overdue = Sanction::query()
            ->where('estado', Sanction::STATUS_VIGENTE)
            ->where('medida_instantanea', SanctionRule::MEASURE_SUSPENSION_TEMPORAL)
            ->whereNotNull('vence_en')
            ->where('vence_en', '<=', $now)
            ->get();

        $count = 0;

        foreach ($overdue as $sanction) {
            $sanction->update([
                'estado' => Sanction::STATUS_CUMPLIDA,
                'cerrada_en' => null,
                'cerrado_por_id' => null,
            ]);

            activity()
                ->performedOn($sanction)
                ->withProperties([
                    'vence_en' => $sanction->vence_en?->toIso8601String(),
                ])
                ->log('Suspensión temporal vencida marcada como CUMPLIDA por el sistema (RF-20).');

            $count++;
        }

        return $count;
    }
}
