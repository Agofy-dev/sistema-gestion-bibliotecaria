<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\SanctionRule;
use Illuminate\Database\Seeder;

/**
 * Catálogo inicial **técnico** de reglas de sanción (RF-20, RF-21).
 *
 * ⚠️ Provisional: las conductas y medidas provienen del catálogo del RF y de la
 * tabla de referencia de F5-T4, pero la asignación de permisos restringidos es
 * una propuesta técnica sujeta a validación institucional. Las reglas que no
 * restringen funciones quedan explícitamente sin permisos (RF-21).
 *
 * Idempotente: actualiza por `conduct` y sincroniza los permisos por nombre.
 */
class SanctionRuleSeeder extends Seeder
{
    /**
     * @var array<int, array{
     *     conduct: string,
     *     severity: string,
     *     measure_type: string,
     *     duration_days: int|null,
     *     permissions: array<int, string>
     * }>
     */
    private const RULES = [
        [
            'conduct' => 'Uso indebido de la sala',
            'severity' => SanctionRule::SEVERITY_BAJO,
            'measure_type' => SanctionRule::MEASURE_AMONESTACION,
            'duration_days' => null,
            'permissions' => [],
        ],
        [
            'conduct' => 'Rayar o marcar un ejemplar',
            'severity' => SanctionRule::SEVERITY_BAJO,
            'measure_type' => SanctionRule::MEASURE_AMONESTACION,
            'duration_days' => null,
            'permissions' => [],
        ],
        [
            'conduct' => 'Dañar un ejemplar',
            'severity' => SanctionRule::SEVERITY_MEDIO,
            'measure_type' => SanctionRule::MEASURE_REPOSICION_EJEMPLAR,
            'duration_days' => null,
            'permissions' => ['read_in_room'],
        ],
        [
            'conduct' => 'Reincidencia en daños',
            'severity' => SanctionRule::SEVERITY_ALTO,
            'measure_type' => SanctionRule::MEASURE_SUSPENSION_TEMPORAL,
            'duration_days' => 30,
            'permissions' => ['read_in_room'],
        ],
        [
            'conduct' => 'Sustraer un ejemplar',
            'severity' => SanctionRule::SEVERITY_ALTO,
            'measure_type' => SanctionRule::MEASURE_BLOQUEO_DEFINITIVO,
            'duration_days' => null,
            'permissions' => Permission::LECTOR_PERMISSIONS,
        ],
    ];

    public function run(): void
    {
        foreach (self::RULES as $definition) {
            /** @var SanctionRule $rule */
            $rule = SanctionRule::updateOrCreate(
                ['conduct' => $definition['conduct']],
                [
                    'severity' => $definition['severity'],
                    'measure_type' => $definition['measure_type'],
                    'duration_days' => $definition['duration_days'],
                    'is_active' => true,
                ]
            );

            $permissionIds = Permission::query()
                ->whereIn('name', $definition['permissions'])
                ->pluck('id')
                ->all();

            $rule->permissions()->sync($permissionIds);
        }
    }
}
