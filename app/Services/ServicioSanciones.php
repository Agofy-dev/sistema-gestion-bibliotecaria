<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\ExcepcionReglaNegocio;
use App\Models\Incidencia;
use App\Models\ReglaSancion;
use App\Models\Sancion;
use App\Models\Usuario;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Aplicación, cierre y expiración de sanciones (RF-20, RN-10).
 *
 * `aplicar()` copia la fotografía de la regla y sus permisos restringidos; a
 * partir de ahí la sanción es inmutable aunque la regla cambie. `cerrar()` solo
 * sella el cierre manual; la suspensión temporal vence sola por
 * `vence_en` y queda `CUMPLIDA` sin `cerrada_en`.
 */
class ServicioSanciones
{
    /**
     * Aplica una regla activa a una incidencia pendiente.
     *
     * @throws ExcepcionReglaNegocio si la incidencia no es sancionable o la regla está inactiva
     */
    public function aplicar(Incidencia $incidencia, ReglaSancion $regla, Usuario $director): Sancion
    {
        return DB::transaction(function () use ($incidencia, $regla, $director): Sancion {
            /** @var Incidencia|null $bloqueada */
            $bloqueada = Incidencia::query()
                ->whereKey($incidencia->getKey())
                ->lockForUpdate()
                ->first();

            if ($bloqueada === null) {
                throw new ExcepcionReglaNegocio('incidencia_id', 'La incidencia ya no existe.');
            }

            if (! $bloqueada->estaPendiente()) {
                throw new ExcepcionReglaNegocio(
                    'incidencia_id',
                    'Solo una incidencia pendiente puede sancionarse.'
                );
            }

            if ($bloqueada->sancion()->exists()) {
                throw new ExcepcionReglaNegocio(
                    'incidencia_id',
                    'La incidencia ya tiene una sanción registrada.'
                );
            }

            /** @var ReglaSancion|null $reglaBloqueada */
            $reglaBloqueada = ReglaSancion::query()
                ->whereKey($regla->getKey())
                ->lockForUpdate()
                ->first();

            if ($reglaBloqueada === null) {
                throw new ExcepcionReglaNegocio('regla_sancion_id', 'La regla seleccionada ya no existe.');
            }

            if (! $reglaBloqueada->estaActiva()) {
                throw new ExcepcionReglaNegocio(
                    'regla_sancion_id',
                    'La regla seleccionada está deshabilitada y no puede aplicarse.'
                );
            }

            $aplicadaEn = now();
            $venceEn = $reglaBloqueada->tipo_medida === ReglaSancion::MEDIDA_SUSPENSION_TEMPORAL
                ? $aplicadaEn->copy()->addDays((int) $reglaBloqueada->dias_duracion)
                : null;

            $sancion = Sancion::create([
                'incidencia_id' => $bloqueada->id,
                'regla_sancion_id' => $reglaBloqueada->id,
                'decidido_por_id' => $director->id,
                'aplicada_en' => $aplicadaEn,
                'estado' => Sancion::ESTADO_VIGENTE,
                'vence_en' => $venceEn,
                'cerrada_en' => null,
                'cerrado_por_id' => null,
                'conducta_instantanea' => $reglaBloqueada->conducta,
                'gravedad_instantanea' => $reglaBloqueada->gravedad,
                'medida_instantanea' => $reglaBloqueada->tipo_medida,
                'dias_duracion_instantanea' => $reglaBloqueada->dias_duracion,
            ]);

            // Copia de los permisos restringidos vigentes de la regla.
            $permisoIds = $reglaBloqueada->permisos()->pluck('permisos.id')->all();
            $sancion->permisos()->sync($permisoIds);

            $bloqueada->update(['estado' => Incidencia::ESTADO_SANCIONADA]);

            activity()
                ->performedOn($sancion)
                ->causedBy($director)
                ->withProperties([
                    'incidencia_id' => $bloqueada->id,
                    'regla_sancion_id' => $reglaBloqueada->id,
                    'conducta' => $sancion->conducta_instantanea,
                    'gravedad' => $sancion->gravedad_instantanea,
                    'medida' => $sancion->medida_instantanea,
                    'dias_duracion' => $sancion->dias_duracion_instantanea,
                    'vence_en' => $venceEn?->toIso8601String(),
                    'permisos_restringidos' => $reglaBloqueada->permisos()->pluck('codigo')->all(),
                ])
                ->log('Sanción aplicada por el Director (RF-20).');

            $this->rechazarSolicitudesRestringidas($sancion, $reglaBloqueada, $bloqueada);

            return $sancion->load('permisos');
        });
    }

    /**
     * Rechaza las solicitudes de lectura pendientes si la sanción retira
     * `leer_en_sala` (Frente 4). Corre dentro de la transacción de `aplicar()`.
     */
    private function rechazarSolicitudesRestringidas(
        Sancion $sancion,
        ReglaSancion $regla,
        Incidencia $incidencia
    ): void {
        $retiraLecturaEnSala = $regla->permisos()
            ->where('codigo', 'leer_en_sala')
            ->exists();

        if (! $retiraLecturaEnSala) {
            return;
        }

        $lector = $incidencia->lector()->first();

        if ($lector === null) {
            return;
        }

        /** @var ServicioSolicitudesLectura $servicioSolicitudes */
        $servicioSolicitudes = app(ServicioSolicitudesLectura::class);

        $servicioSolicitudes->rechazarPorSancion(
            $lector,
            sprintf(
                'Sanción vigente: %s. La lectura en sala queda restringida.',
                $sancion->conducta_instantanea
            ),
            true
        );
    }

    /**
     * Cierra manualmente una sanción vigente.
     *
     * @throws ExcepcionReglaNegocio si la sanción no está vigente o el cierre no corresponde a la medida
     */
    public function cerrar(Sancion $sancion, Usuario $director, string $resultado): Sancion
    {
        if (! in_array($resultado, [Sancion::ESTADO_LEVANTADA, Sancion::ESTADO_CUMPLIDA], true)) {
            throw new ExcepcionReglaNegocio(
                'resultado',
                'El cierre debe ser LEVANTADA o CUMPLIDA.'
            );
        }

        return DB::transaction(function () use ($sancion, $director, $resultado): Sancion {
            /** @var Sancion|null $bloqueada */
            $bloqueada = Sancion::query()
                ->whereKey($sancion->getKey())
                ->lockForUpdate()
                ->first();

            if ($bloqueada === null) {
                throw new ExcepcionReglaNegocio('resultado', 'La sanción ya no existe.');
            }

            if (! $bloqueada->estaActiva()) {
                throw new ExcepcionReglaNegocio('resultado', 'Solo una sanción vigente puede cerrarse.');
            }

            if ($resultado === Sancion::ESTADO_CUMPLIDA
                && $bloqueada->medida_instantanea === ReglaSancion::MEDIDA_BLOQUEO_DEFINITIVO) {
                throw new ExcepcionReglaNegocio(
                    'resultado',
                    'El bloqueo definitivo solo puede terminar mediante LEVANTADA.'
                );
            }

            $cerradaEn = now();

            $bloqueada->update([
                'estado' => $resultado,
                'cerrada_en' => $cerradaEn,
                'cerrado_por_id' => $director->id,
            ]);

            activity()
                ->performedOn($bloqueada)
                ->causedBy($director)
                ->withProperties([
                    'resultado' => $resultado,
                    'cerrada_en' => $cerradaEn->toIso8601String(),
                ])
                ->log('Sanción cerrada manualmente por el Director (RF-20).');

            return $bloqueada->refresh();
        });
    }

    /**
     * Marca `CUMPLIDA` las suspensiones temporales vencidas, sin cierre manual.
     *
     * @return int número de sanciones actualizadas
     */
    public function expirarVencidas(?Carbon $ahora = null): int
    {
        $ahora ??= now();

        $vencidas = Sancion::query()
            ->where('estado', Sancion::ESTADO_VIGENTE)
            ->where('medida_instantanea', ReglaSancion::MEDIDA_SUSPENSION_TEMPORAL)
            ->whereNotNull('vence_en')
            ->where('vence_en', '<=', $ahora)
            ->get();

        $cantidad = 0;

        foreach ($vencidas as $sancion) {
            $sancion->update([
                'estado' => Sancion::ESTADO_CUMPLIDA,
                'cerrada_en' => null,
                'cerrado_por_id' => null,
            ]);

            activity()
                ->performedOn($sancion)
                ->withProperties([
                    'vence_en' => $sancion->vence_en?->toIso8601String(),
                ])
                ->log('Suspensión temporal vencida marcada como CUMPLIDA por el sistema (RF-20).');

            $cantidad++;
        }

        return $cantidad;
    }
}
