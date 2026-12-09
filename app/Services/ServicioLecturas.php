<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\ExcepcionReglaNegocio;
use App\Models\Ejemplar;
use App\Models\Lectura;
use App\Models\Usuario;
use App\Support\HorarioBiblioteca;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Registro y cierre de lecturas en sala (RN-01…RN-07).
 *
 * `registrar()` es el único punto que crea lecturas; `finalizar()` delega en
 * `ServicioInspecciones` porque no existe finalización sin inspección (RN-04).
 *
 * Frente 5: un lector puede mantener hasta `MAX_LECTURAS` lecturas activas y
 * toda entrega o devolución debe ocurrir dentro del horario de la biblioteca.
 *
 * Frente 5B: el lector dueño pausa su lectura (continuaré mañana, con reserva
 * del ejemplar hasta las 16:00 del siguiente día hábil) o pide la devolución
 * (no quiero seguir / lo terminé). El cierre definitivo sigue siendo la
 * inspección física obligatoria.
 */
class ServicioLecturas
{
    /** Límite de lecturas activas simultáneas por lector (Frente 5). */
    public const MAX_LECTURAS = ServicioSolicitudesLectura::MAX_LECTURAS;

    /**
     * Registra una lectura en sala.
     *
     * @throws ExcepcionReglaNegocio si el lector o el ejemplar no pueden usarse
     */
    public function registrar(Usuario $lector, Ejemplar $ejemplar, Usuario $registradoPor): Lectura
    {
        $this->asegurarHorarioDeAtencion();

        try {
            return DB::transaction(function () use ($lector, $ejemplar, $registradoPor): Lectura {
                /** @var Usuario|null $lectorBloqueado */
                $lectorBloqueado = Usuario::query()
                    ->whereKey($lector->getKey())
                    ->lockForUpdate()
                    ->first();

                /** @var Ejemplar|null $ejemplarBloqueado */
                $ejemplarBloqueado = Ejemplar::query()
                    ->whereKey($ejemplar->getKey())
                    ->lockForUpdate()
                    ->first();

                if ($lectorBloqueado === null || $lectorBloqueado->estado !== Usuario::ESTADO_ACTIVA) {
                    throw new ExcepcionReglaNegocio(
                        'lector_id',
                        'El lector no existe o su cuenta está deshabilitada.'
                    );
                }

                if ($lectorBloqueado->tieneRestriccionActiva('leer_en_sala')) {
                    throw new ExcepcionReglaNegocio(
                        'lector_id',
                        'El lector tiene una sanción vigente que restringe la lectura en sala (RF-20).'
                    );
                }

                if (! $lectorBloqueado->tienePermiso('leer_en_sala')) {
                    throw new ExcepcionReglaNegocio(
                        'lector_id',
                        'El lector no tiene habilitada la lectura en sala.'
                    );
                }

                if ($ejemplarBloqueado === null) {
                    throw new ExcepcionReglaNegocio('ejemplar_id', 'El ejemplar no existe.');
                }

                if ($ejemplarBloqueado->estado_operativo !== Ejemplar::ESTADO_ACTIVO) {
                    throw new ExcepcionReglaNegocio(
                        'ejemplar_id',
                        'El ejemplar no está operativo para lectura en sala.'
                    );
                }

                if ($this->contarLecturasActivas($lectorBloqueado) >= self::MAX_LECTURAS) {
                    throw new ExcepcionReglaNegocio(
                        'lector_id',
                        sprintf(
                            'Estimado lector, ha alcanzado el máximo de %d lecturas activas. Para solicitar otro libro, debe devolver al menos uno.',
                            self::MAX_LECTURAS
                        )
                    );
                }

                if ($this->tieneLecturaActivaDelEjemplar($ejemplarBloqueado)) {
                    throw new ExcepcionReglaNegocio(
                        'ejemplar_id',
                        'El ejemplar está siendo usado en otra lectura activa.'
                    );
                }

                if ($ejemplarBloqueado->es_restringido && ! $registradoPor->tieneRol('director')) {
                    abort(403, 'Solo el Director puede registrar lecturas de ejemplares restringidos (RN-06).');
                }

                $lectura = Lectura::create([
                    'lector_id' => $lectorBloqueado->id,
                    'ejemplar_id' => $ejemplarBloqueado->id,
                    'registrado_por_id' => $registradoPor->id,
                    'iniciada_en' => now(),
                    'finalizada_en' => null,
                ]);

                if ($ejemplarBloqueado->es_restringido) {
                    activity()
                        ->performedOn($lectura)
                        ->causedBy($registradoPor)
                        ->withProperties([
                            'lector_id' => $lectorBloqueado->id,
                            'ejemplar_id' => $ejemplarBloqueado->id,
                            'registrada_en' => $lectura->iniciada_en?->toIso8601String(),
                            'restringido' => true,
                        ])
                        ->log('Lectura en sala de ejemplar restringido registrada por el Director (RN-07).');
                }

                return $lectura;
            });
        } catch (QueryException $exception) {
            // Carrera entre dos peticiones: el índice único parcial del
            // ejemplar es la última defensa de RN-02.
            if ($this->esColisionDeLecturaActiva($exception)) {
                throw new ExcepcionReglaNegocio(
                    'ejemplar_id',
                    'Ya existe una lectura activa para este ejemplar (RN-02).'
                );
            }

            throw $exception;
        }
    }

    /**
     * Finaliza la lectura con la inspección física obligatoria (RN-04).
     *
     * @param array{resultado: string, observaciones?: string|null} $inspeccion
     */
    public function finalizar(Lectura $lectura, Usuario $actor, array $inspeccion): Lectura
    {
        /** @var ServicioInspecciones $servicioInspecciones */
        $servicioInspecciones = app(ServicioInspecciones::class);

        $servicioInspecciones->inspeccionar(
            $lectura,
            $actor,
            $inspeccion['resultado'],
            $inspeccion['observaciones'] ?? null
        );

        return $lectura->refresh();
    }

    /**
     * Pausa la lectura del propio lector (Frente 5B).
     *
     * `CONTINUARE_MANANA` reserva el ejemplar hasta las 16:00 del siguiente día
     * hábil; `NO_SEGUIR` y `TERMINE` la dejan en devolución pendiente sin
     * reserva. Solo una lectura activa (sin pausa, devolución ni cierre) puede
     * pausarse.
     *
     * @throws ExcepcionReglaNegocio si el motivo no es válido o la lectura no está activa
     */
    public function pausar(Lectura $lectura, Usuario $lector, string $motivo): Lectura
    {
        $this->asegurarMotivoValido($motivo);

        return DB::transaction(function () use ($lectura, $lector, $motivo): Lectura {
            $bloqueada = $this->bloquearLectura($lectura);
            $this->asegurarDuenio($bloqueada, $lector);

            if (! $bloqueada->estaActiva() || $bloqueada->estaPausada() || $bloqueada->enDevolucionPendiente()) {
                throw new ExcepcionReglaNegocio(
                    'estado',
                    'Solo una lectura activa puede pausarse.'
                );
            }

            $ahora = now();

            if ($motivo === Lectura::MOTIVO_CONTINUARE_MANANA) {
                $reservaVenceEn = app(HorarioBiblioteca::class)->proximaReserva($ahora);

                $bloqueada->update([
                    'pausada_en' => $ahora,
                    'motivo_pausa' => $motivo,
                    'reserva_vence_en' => $reservaVenceEn,
                    'devolucion_solicitada_en' => null,
                ]);

                activity()
                    ->performedOn($bloqueada)
                    ->causedBy($lector)
                    ->withProperties([
                        'estado' => Lectura::ESTADO_PAUSADA,
                        'motivo_pausa' => $motivo,
                        'reserva_vence_en' => $reservaVenceEn->toIso8601String(),
                    ])
                    ->log('Lectura en sala pausada con reserva del ejemplar (Frente 5B).');
            } else {
                $bloqueada->update([
                    'pausada_en' => null,
                    'motivo_pausa' => $motivo,
                    'reserva_vence_en' => null,
                    'devolucion_solicitada_en' => $ahora,
                ]);

                activity()
                    ->performedOn($bloqueada)
                    ->causedBy($lector)
                    ->withProperties([
                        'estado' => Lectura::ESTADO_DEVOLUCION_PENDIENTE,
                        'motivo_pausa' => $motivo,
                    ])
                    ->log('Lectura en sala marcada con devolución pendiente (Frente 5B).');
            }

            return $bloqueada->refresh();
        });
    }

    /**
     * Reanuda una lectura pausada antes de que venza su reserva (Frente 5B).
     *
     * @throws ExcepcionReglaNegocio si la lectura no está pausada o la reserva ya venció
     */
    public function reanudar(Lectura $lectura, Usuario $lector): Lectura
    {
        return DB::transaction(function () use ($lectura, $lector): Lectura {
            $bloqueada = $this->bloquearLectura($lectura);
            $this->asegurarDuenio($bloqueada, $lector);

            if (! $bloqueada->estaPausada()) {
                throw new ExcepcionReglaNegocio(
                    'estado',
                    'Solo una lectura pausada puede reanudarse.'
                );
            }

            if ($bloqueada->reservaVencida()) {
                throw new ExcepcionReglaNegocio(
                    'reserva',
                    'La reserva del ejemplar ya venció; entregue el ejemplar para registrar la devolución.'
                );
            }

            $bloqueada->update([
                'pausada_en' => null,
                'motivo_pausa' => null,
                'reserva_vence_en' => null,
            ]);

            activity()
                ->performedOn($bloqueada)
                ->causedBy($lector)
                ->withProperties(['estado' => Lectura::ESTADO_ACTIVA])
                ->log('Lectura en sala reanudada por el lector (Frente 5B).');

            return $bloqueada->refresh();
        });
    }

    /**
     * Marca la lectura como devolución pendiente (Frente 5B).
     *
     * Vale para una lectura activa o pausada; limpia la pausa y la reserva. El
     * Bibliotecario confirma con la inspección física obligatoria.
     *
     * @throws ExcepcionReglaNegocio si la lectura ya está cerrada o pendiente
     */
    public function solicitarDevolucion(Lectura $lectura, Usuario $lector, ?string $motivo = null): Lectura
    {
        if ($motivo !== null) {
            $this->asegurarMotivoValido($motivo);
        }

        return DB::transaction(function () use ($lectura, $lector, $motivo): Lectura {
            $bloqueada = $this->bloquearLectura($lectura);
            $this->asegurarDuenio($bloqueada, $lector);

            if (! $bloqueada->estaActiva() || $bloqueada->enDevolucionPendiente()) {
                throw new ExcepcionReglaNegocio(
                    'estado',
                    'Solo una lectura activa o pausada puede pasar a devolución pendiente.'
                );
            }

            $solicitadaEn = now();

            $bloqueada->update([
                'pausada_en' => null,
                'motivo_pausa' => $motivo,
                'reserva_vence_en' => null,
                'devolucion_solicitada_en' => $solicitadaEn,
            ]);

            activity()
                ->performedOn($bloqueada)
                ->causedBy($lector)
                ->withProperties([
                    'estado' => Lectura::ESTADO_DEVOLUCION_PENDIENTE,
                    'motivo_pausa' => $motivo,
                    'devolucion_solicitada_en' => $solicitadaEn->toIso8601String(),
                ])
                ->log('Devolución de lectura en sala solicitada por el lector (Frente 5B).');

            return $bloqueada->refresh();
        });
    }

    /**
     * @throws ExcepcionReglaNegocio si la lectura ya no existe
     */
    private function bloquearLectura(Lectura $lectura): Lectura
    {
        /** @var Lectura|null $bloqueada */
        $bloqueada = Lectura::query()
            ->whereKey($lectura->getKey())
            ->lockForUpdate()
            ->first();

        if ($bloqueada === null) {
            throw new ExcepcionReglaNegocio('lectura', 'La lectura ya no existe.');
        }

        return $bloqueada;
    }

    /**
     * La pausa y la devolución solo las gestiona el lector dueño de la lectura.
     */
    private function asegurarDuenio(Lectura $lectura, Usuario $lector): void
    {
        if ((int) $lectura->lector_id !== (int) $lector->getKey()) {
            abort(403, 'Solo el lector dueño de la lectura puede gestionarla.');
        }
    }

    /**
     * @throws ExcepcionReglaNegocio si el motivo no está entre los permitidos
     */
    private function asegurarMotivoValido(string $motivo): void
    {
        if (! array_key_exists($motivo, Lectura::MOTIVOS)) {
            throw new ExcepcionReglaNegocio(
                'motivo_pausa',
                'El motivo debe ser CONTINUARE_MANANA, NO_SEGUIR o TERMINE.'
            );
        }
    }

    private function contarLecturasActivas(Usuario $lector): int
    {
        return Lectura::query()
            ->where('lector_id', $lector->id)
            ->whereNull('finalizada_en')
            ->count();
    }

    private function tieneLecturaActivaDelEjemplar(Ejemplar $ejemplar): bool
    {
        return Lectura::query()
            ->where('ejemplar_id', $ejemplar->id)
            ->whereNull('finalizada_en')
            ->exists();
    }

    private function esColisionDeLecturaActiva(QueryException $exception): bool
    {
        $sqlState = (string) ($exception->errorInfo[0] ?? '');
        $message = $exception->getMessage();

        if (! in_array($sqlState, ['23000', '23505'], true)
            && ! str_contains($message, 'lecturas_')) {
            return false;
        }

        return str_contains($message, 'lecturas_ejemplar_activo')
            || str_contains($message, 'lecturas.ejemplar_id');
    }

    /**
     * Rechaza entregas y devoluciones fuera del horario cuando la validación
     * está activa.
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
