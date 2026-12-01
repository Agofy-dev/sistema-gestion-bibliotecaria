<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Incident;
use App\Models\Sanction;
use App\Models\SanctionRule;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Aplicación, cierre y expiración de sanciones (RF-20, RN-10).
 *
 * `apply()` copia la fotografía de la regla y sus permisos restringidos; a
 * partir de ahí la sanción es inmutable aunque la regla cambie. `close()` solo
 * sella el cierre manual; la suspensión temporal vence sola por
 * `expires_at` y queda `CUMPLIDA` sin `closed_at`.
 */
class SanctionService
{
    /**
     * Aplica una regla activa a una incidencia pendiente.
     *
     * @throws BusinessRuleException si la incidencia no es sancionable o la regla está inactiva
     */
    public function apply(Incident $incident, SanctionRule $rule, User $director): Sanction
    {
        return DB::transaction(function () use ($incident, $rule, $director): Sanction {
            /** @var Incident|null $locked */
            $locked = Incident::query()
                ->whereKey($incident->getKey())
                ->lockForUpdate()
                ->first();

            if ($locked === null) {
                throw new BusinessRuleException('incident_id', 'La incidencia ya no existe.');
            }

            if (! $locked->isPending()) {
                throw new BusinessRuleException(
                    'incident_id',
                    'Solo una incidencia pendiente puede sancionarse.'
                );
            }

            if ($locked->sanction()->exists()) {
                throw new BusinessRuleException(
                    'incident_id',
                    'La incidencia ya tiene una sanción registrada.'
                );
            }

            /** @var SanctionRule|null $lockedRule */
            $lockedRule = SanctionRule::query()
                ->whereKey($rule->getKey())
                ->lockForUpdate()
                ->first();

            if ($lockedRule === null) {
                throw new BusinessRuleException('sanction_rule_id', 'La regla seleccionada ya no existe.');
            }

            if (! $lockedRule->isActive()) {
                throw new BusinessRuleException(
                    'sanction_rule_id',
                    'La regla seleccionada está deshabilitada y no puede aplicarse.'
                );
            }

            $appliedAt = now();
            $expiresAt = $lockedRule->measure_type === SanctionRule::MEASURE_SUSPENSION_TEMPORAL
                ? $appliedAt->copy()->addDays((int) $lockedRule->duration_days)
                : null;

            $sanction = Sanction::create([
                'incident_id' => $locked->id,
                'sanction_rule_id' => $lockedRule->id,
                'decided_by_user_id' => $director->id,
                'applied_at' => $appliedAt,
                'status' => Sanction::STATUS_VIGENTE,
                'expires_at' => $expiresAt,
                'closed_at' => null,
                'closed_by_user_id' => null,
                'conduct_snapshot' => $lockedRule->conduct,
                'severity_snapshot' => $lockedRule->severity,
                'measure_snapshot' => $lockedRule->measure_type,
                'duration_days_snapshot' => $lockedRule->duration_days,
            ]);

            // Copia de los permisos restringidos vigentes de la regla.
            $permissionIds = $lockedRule->permissions()->pluck('permissions.id')->all();
            $sanction->permissions()->sync($permissionIds);

            $locked->update(['status' => Incident::STATUS_SANCIONADA]);

            activity()
                ->performedOn($sanction)
                ->causedBy($director)
                ->withProperties([
                    'incident_id' => $locked->id,
                    'sanction_rule_id' => $lockedRule->id,
                    'conduct' => $sanction->conduct_snapshot,
                    'severity' => $sanction->severity_snapshot,
                    'measure' => $sanction->measure_snapshot,
                    'duration_days' => $sanction->duration_days_snapshot,
                    'expires_at' => $expiresAt?->toIso8601String(),
                    'restricted_permissions' => $lockedRule->permissions()->pluck('name')->all(),
                ])
                ->log('Sanción aplicada por el Director (RF-20).');

            return $sanction->load('permissions');
        });
    }

    /**
     * Cierra manualmente una sanción vigente.
     *
     * @throws BusinessRuleException si la sanción no está vigente o el cierre no corresponde a la medida
     */
    public function close(Sanction $sanction, User $director, string $outcome): Sanction
    {
        if (! in_array($outcome, [Sanction::STATUS_LEVANTADA, Sanction::STATUS_CUMPLIDA], true)) {
            throw new BusinessRuleException(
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
                throw new BusinessRuleException('outcome', 'La sanción ya no existe.');
            }

            if (! $locked->isActive()) {
                throw new BusinessRuleException('outcome', 'Solo una sanción vigente puede cerrarse.');
            }

            if ($outcome === Sanction::STATUS_CUMPLIDA
                && $locked->measure_snapshot === SanctionRule::MEASURE_BLOQUEO_DEFINITIVO) {
                throw new BusinessRuleException(
                    'outcome',
                    'El bloqueo definitivo solo puede terminar mediante LEVANTADA.'
                );
            }

            $closedAt = now();

            $locked->update([
                'status' => $outcome,
                'closed_at' => $closedAt,
                'closed_by_user_id' => $director->id,
            ]);

            activity()
                ->performedOn($locked)
                ->causedBy($director)
                ->withProperties([
                    'outcome' => $outcome,
                    'closed_at' => $closedAt->toIso8601String(),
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
            ->where('status', Sanction::STATUS_VIGENTE)
            ->where('measure_snapshot', SanctionRule::MEASURE_SUSPENSION_TEMPORAL)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', $now)
            ->get();

        $count = 0;

        foreach ($overdue as $sanction) {
            $sanction->update([
                'status' => Sanction::STATUS_CUMPLIDA,
                'closed_at' => null,
                'closed_by_user_id' => null,
            ]);

            activity()
                ->performedOn($sanction)
                ->withProperties([
                    'expires_at' => $sanction->expires_at?->toIso8601String(),
                ])
                ->log('Suspensión temporal vencida marcada como CUMPLIDA por el sistema (RF-20).');

            $count++;
        }

        return $count;
    }
}
