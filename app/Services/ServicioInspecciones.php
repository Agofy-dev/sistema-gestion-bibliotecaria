<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\ExcepcionReglaNegocio;
use App\Models\Inspeccion;
use App\Models\Lectura;
use App\Models\Usuario;
use App\Support\HorarioBiblioteca;
use Illuminate\Support\Facades\DB;

/**
 * Inspección física obligatoria (RN-04).
 *
 * `inspeccionar()` crea la inspección original y sella la finalización de la
 * lectura en la misma transacción; el cierre limpia la pausa, la reserva y la
 * devolución solicitada (Frente 5B). `corregir()` agrega una inspección que
 * corrige a una original de la misma lectura, una sola vez. El resultado no
 * escribe condición ni disponibilidad en `ejemplares`: se derivan.
 */
class ServicioInspecciones
{
    /**
     * @throws ExcepcionReglaNegocio si la lectura ya está finalizada o el resultado no es válido
     */
    public function inspeccionar(Lectura $lectura, Usuario $inspector, string $resultado, ?string $observaciones): Inspeccion
    {
        $this->asegurarHorarioDeAtencion();
        $this->asegurarResultadoValido($resultado);
        $this->asegurarDirectorParaRestringido($lectura, $inspector);

        if (! $lectura->estaActiva()) {
            throw new ExcepcionReglaNegocio(
                'resultado',
                'La lectura ya fue finalizada; registre una corrección sobre la inspección vigente.'
            );
        }

        return DB::transaction(function () use ($lectura, $inspector, $resultado, $observaciones): Inspeccion {
            /** @var Lectura|null $lecturaBloqueada */
            $lecturaBloqueada = Lectura::query()
                ->whereKey($lectura->getKey())
                ->lockForUpdate()
                ->first();

            if ($lecturaBloqueada === null || ! $lecturaBloqueada->estaActiva()) {
                throw new ExcepcionReglaNegocio(
                    'resultado',
                    'La lectura ya fue finalizada por otra operación.'
                );
            }

            if ($lecturaBloqueada->inspecciones()->exists()) {
                throw new ExcepcionReglaNegocio(
                    'resultado',
                    'La lectura ya tiene una inspección registrada.'
                );
            }

            $inspeccionadaEn = now();

            $inspeccion = Inspeccion::create([
                'lectura_id' => $lecturaBloqueada->id,
                'inspeccionado_por_id' => $inspector->id,
                'inspeccionada_en' => $inspeccionadaEn,
                'resultado' => $resultado,
                'observaciones' => $observaciones,
                'corrige_inspeccion_id' => null,
            ]);

            $lecturaBloqueada->update([
                'finalizada_en' => $inspeccionadaEn,
                'pausada_en' => null,
                'motivo_pausa' => null,
                'reserva_vence_en' => null,
                'devolucion_solicitada_en' => null,
            ]);

            activity()
                ->performedOn($lecturaBloqueada)
                ->causedBy($inspector)
                ->withProperties([
                    'inspeccion_id' => $inspeccion->id,
                    'resultado' => $resultado,
                    'observaciones' => $observaciones,
                    'inspeccionada_en' => $inspeccionadaEn->toIso8601String(),
                ])
                ->log('Inspección física de devolución registrada (RN-04).');

            return $inspeccion;
        });
    }

    /**
     * Corrige una inspección original de la misma lectura.
     *
     * @throws ExcepcionReglaNegocio si la original ya fue corregida, es una corrección o la lectura no está finalizada
     */
    public function corregir(Inspeccion $original, Usuario $inspector, string $resultado, ?string $observaciones): Inspeccion
    {
        $this->asegurarResultadoValido($resultado);

        if ($original->esCorreccion()) {
            throw new ExcepcionReglaNegocio(
                'resultado',
                'Una corrección no puede corregirse; corrija la inspección original.'
            );
        }

        $lectura = $original->lectura;

        if ($lectura === null) {
            throw new ExcepcionReglaNegocio('resultado', 'La inspección no tiene una lectura asociada.');
        }

        if ($lectura->estaActiva()) {
            throw new ExcepcionReglaNegocio(
                'resultado',
                'La lectura aún está activa; use la finalización con inspección.'
            );
        }

        $this->asegurarDirectorParaRestringido($lectura, $inspector);

        return DB::transaction(function () use ($original, $inspector, $resultado, $observaciones, $lectura): Inspeccion {
            /** @var Inspeccion|null $originalBloqueada */
            $originalBloqueada = Inspeccion::query()
                ->whereKey($original->getKey())
                ->lockForUpdate()
                ->first();

            if ($originalBloqueada === null) {
                throw new ExcepcionReglaNegocio('resultado', 'La inspección original ya no existe.');
            }

            if ($originalBloqueada->corrige_inspeccion_id !== null) {
                throw new ExcepcionReglaNegocio(
                    'resultado',
                    'Una corrección no puede corregirse; corrija la inspección original.'
                );
            }

            if ($originalBloqueada->correcciones()->exists()) {
                throw new ExcepcionReglaNegocio(
                    'resultado',
                    'Esta inspección ya fue corregida; cada original admite una sola corrección.'
                );
            }

            $correccion = Inspeccion::create([
                'lectura_id' => $originalBloqueada->lectura_id,
                'inspeccionado_por_id' => $inspector->id,
                'inspeccionada_en' => now(),
                'resultado' => $resultado,
                'observaciones' => $observaciones,
                'corrige_inspeccion_id' => $originalBloqueada->id,
            ]);

            activity()
                ->performedOn($lectura)
                ->causedBy($inspector)
                ->withProperties([
                    'inspeccion_id' => $correccion->id,
                    'corrige_inspeccion_id' => $originalBloqueada->id,
                    'resultado' => $resultado,
                    'observaciones' => $observaciones,
                ])
                ->log('Corrección de inspección física registrada (RN-04).');

            return $correccion;
        });
    }

    private function asegurarResultadoValido(string $resultado): void
    {
        if (! array_key_exists($resultado, Inspeccion::RESULTADOS)) {
            throw new ExcepcionReglaNegocio(
                'resultado',
                'El resultado de la inspección debe ser BUENAS_CONDICIONES o CON_DAÑOS.'
            );
        }
    }

    private function asegurarDirectorParaRestringido(Lectura $lectura, Usuario $inspector): void
    {
        $ejemplar = $lectura->ejemplar;

        if ($ejemplar !== null && $ejemplar->es_restringido && ! $inspector->tieneRol('director')) {
            abort(403, 'Solo el Director puede inspeccionar ejemplares restringidos (RN-06).');
        }
    }

    /**
     * La devolución con inspección solo se registra dentro del horario.
     *
     * @throws ExcepcionReglaNegocio si la biblioteca está cerrada
     */
    private function asegurarHorarioDeAtencion(): void
    {
        if (! (bool) config('biblioteca.validar_horario', true)) {
            return;
        }

        $ahora = now();
        $horario = app(HorarioBiblioteca::class);

        if (! $horario->estaAbierto($ahora)) {
            throw new ExcepcionReglaNegocio('horario', $horario->mensajeFueraDeHorario($ahora));
        }
    }
}
