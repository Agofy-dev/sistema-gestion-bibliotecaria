<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Permiso;
use App\Models\ReglaSancion;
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
class ReglaSancionSeeder extends Seeder
{
    /**
     * @var array<int, array{
     *     conducta: string,
     *     gravedad: string,
     *     tipo_medida: string,
     *     dias_duracion: int|null,
     *     permisos: array<int, string>
     * }>
     */
    private const REGLAS = [
        [
            'conducta' => 'Uso indebido de la sala',
            'gravedad' => ReglaSancion::GRAVEDAD_BAJA,
            'tipo_medida' => ReglaSancion::MEDIDA_AMONESTACION,
            'dias_duracion' => null,
            'permisos' => [],
        ],
        [
            'conducta' => 'Rayar o marcar un ejemplar',
            'gravedad' => ReglaSancion::GRAVEDAD_BAJA,
            'tipo_medida' => ReglaSancion::MEDIDA_AMONESTACION,
            'dias_duracion' => null,
            'permisos' => [],
        ],
        [
            'conducta' => 'Dañar un ejemplar',
            'gravedad' => ReglaSancion::GRAVEDAD_MEDIA,
            'tipo_medida' => ReglaSancion::MEDIDA_REPOSICION_EJEMPLAR,
            'dias_duracion' => null,
            'permisos' => ['leer_en_sala'],
        ],
        [
            'conducta' => 'Reincidencia en daños',
            'gravedad' => ReglaSancion::GRAVEDAD_ALTA,
            'tipo_medida' => ReglaSancion::MEDIDA_SUSPENSION_TEMPORAL,
            'dias_duracion' => 30,
            'permisos' => ['leer_en_sala'],
        ],
        [
            'conducta' => 'Sustraer un ejemplar',
            'gravedad' => ReglaSancion::GRAVEDAD_ALTA,
            'tipo_medida' => ReglaSancion::MEDIDA_BLOQUEO_DEFINITIVO,
            'dias_duracion' => null,
            'permisos' => Permiso::PERMISOS_LECTOR,
        ],
    ];

    public function run(): void
    {
        foreach (self::REGLAS as $definicion) {
            /** @var ReglaSancion $regla */
            $regla = ReglaSancion::updateOrCreate(
                ['conducta' => $definicion['conducta']],
                [
                    'gravedad' => $definicion['gravedad'],
                    'tipo_medida' => $definicion['tipo_medida'],
                    'dias_duracion' => $definicion['dias_duracion'],
                    'activa' => true,
                ]
            );

            $permisoIds = Permiso::query()
                ->whereIn('codigo', $definicion['permisos'])
                ->pluck('id')
                ->all();

            $regla->permisos()->sync($permisoIds);
        }
    }
}
