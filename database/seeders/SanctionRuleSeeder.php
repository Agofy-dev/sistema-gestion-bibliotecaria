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
 * Idempotente: actualiza por `conducta` y sincroniza los permisos por código.
 */
class SanctionRuleSeeder extends Seeder
{
    /**
     * @var array<int, array{
     *     conducta: string,
     *     gravedad: string,
     *     tipo_medida: string,
     *     dias_duracion: int|null,
     *     permissions: array<int, string>
     * }>
     */
    private const RULES = [
        [
            'conducta' => 'Uso indebido de la sala',
            'gravedad' => SanctionRule::SEVERITY_BAJO,
            'tipo_medida' => SanctionRule::MEASURE_AMONESTACION,
            'dias_duracion' => null,
            'permissions' => [],
        ],
        [
            'conducta' => 'Rayar o marcar un ejemplar',
            'gravedad' => SanctionRule::SEVERITY_BAJO,
            'tipo_medida' => SanctionRule::MEASURE_AMONESTACION,
            'dias_duracion' => null,
            'permissions' => [],
        ],
        [
            'conducta' => 'Dañar un ejemplar',
            'gravedad' => SanctionRule::SEVERITY_MEDIO,
            'tipo_medida' => SanctionRule::MEASURE_REPOSICION_EJEMPLAR,
            'dias_duracion' => null,
            'permissions' => ['read_in_room'],
        ],
        [
            'conducta' => 'Reincidencia en daños',
            'gravedad' => SanctionRule::SEVERITY_ALTO,
            'tipo_medida' => SanctionRule::MEASURE_SUSPENSION_TEMPORAL,
            'dias_duracion' => 30,
            'permissions' => ['read_in_room'],
        ],
        [
            'conducta' => 'Sustraer un ejemplar',
            'gravedad' => SanctionRule::SEVERITY_ALTO,
            'tipo_medida' => SanctionRule::MEASURE_BLOQUEO_DEFINITIVO,
            'dias_duracion' => null,
            'permissions' => Permission::LECTOR_PERMISSIONS,
        ],
    ];

    public function run(): void
    {
        foreach (self::RULES as $definition) {
            /** @var SanctionRule $rule */
            $rule = SanctionRule::updateOrCreate(
                ['conducta' => $definition['conducta']],
                [
                    'gravedad' => $definition['gravedad'],
                    'tipo_medida' => $definition['tipo_medida'],
                    'dias_duracion' => $definition['dias_duracion'],
                    'activa' => true,
                ]
            );

            $permissionIds = Permission::query()
                ->whereIn('codigo', $definition['permissions'])
                ->pluck('id')
                ->all();

            $rule->permissions()->sync($permissionIds);
        }
    }
}
