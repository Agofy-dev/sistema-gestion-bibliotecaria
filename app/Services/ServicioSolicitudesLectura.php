<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\ExcepcionReglaNegocio;
use App\Models\Ejemplar;
use App\Models\Lectura;
use App\Models\Libro;
use App\Models\SolicitudLectura;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Solicitudes de lectura en sala (Frente 4).
 *
 * El Lector solicita un ejemplar disponible; el Bibliotecario decide entre
 * aprobar y rechazar con motivo, y la entrega crea la lectura en sala. Toda
 * transición se ejecuta dentro de una transacción con bloqueo de fila y queda
 * auditada en `activity_log`.
 *
 * Las solicitudes `EN_REVISION` y `APROBADA` consumen cupo del límite de
 * `MAX_LECTURAS` lecturas activas por lector. Una sanción que retira
 * `leer_en_sala` rechaza las solicitudes pendientes en la misma transacción en
 * la que se aplica (`ServicioSanciones`).
 */
class ServicioSolicitudesLectura
{
    /** Límite de lecturas activas simultáneas por lector (Frente 5). */
    public const MAX_LECTURAS = 3;

    /** Longitud mínima del motivo de rechazo. */
    public const MOTIVO_MINIMO = 5;

    /**
     * Registra una solicitud de lectura en sala en estado `EN_REVISION`.
     *
     * @throws ExcepcionReglaNegocio si el libro, el ejemplar o el lector no son aptos
     */
    public function solicitar(Usuario $lector, Libro $libro, Ejemplar $ejemplar): SolicitudLectura
    {
        try {
            return DB::transaction(function () use ($lector, $libro, $ejemplar): SolicitudLectura {
                $lectorBloqueado = $this->bloquearLector($lector);
                $libroBloqueado = $this->bloquearLibro($libro);
                $ejemplarBloqueado = $this->bloquearEjemplar($ejemplar);

                $this->validarLector($lectorBloqueado);
                $this->validarLibroEjemplar($libroBloqueado, $ejemplarBloqueado);
                $this->validarSolicitudDuplicada($lectorBloqueado, $ejemplarBloqueado);
                $this->validarCupo($lectorBloqueado);

                $solicitud = SolicitudLectura::create([
                    'lector_id' => $lectorBloqueado->id,
                    'libro_id' => $libroBloqueado->id,
                    'ejemplar_id' => $ejemplarBloqueado->id,
                    'estado' => SolicitudLectura::ESTADO_EN_REVISION,
                    'motivo_rechazo' => null,
                    'revisado_por_id' => null,
                    'revisada_en' => null,
                    'entregada_en' => null,
                    'lectura_id' => null,
                ]);

                activity()
                    ->performedOn($solicitud)
                    ->causedBy($lectorBloqueado)
                    ->withProperties([
                        'libro_id' => $libroBloqueado->id,
                        'ejemplar_id' => $ejemplarBloqueado->id,
                        'estado' => $solicitud->estado,
                    ])
                    ->log('Solicitud de lectura en sala registrada (Frente 4).');

                return $solicitud;
            });
        } catch (QueryException $exception) {
            // Carrera entre dos peticiones: el índice único parcial es la
            // última defensa contra dos solicitudes activas del mismo ejemplar.
            if ($this->esColisionDeSolicitudActiva($exception)) {
                throw new ExcepcionReglaNegocio(
                    'ejemplar_id',
                    'Ya existe una solicitud activa de este lector para el ejemplar seleccionado.'
                );
            }

            throw $exception;
        }
    }

    /**
     * Aprueba una solicitud en revisión.
     *
     * @throws ExcepcionReglaNegocio si la solicitud no es revisable, es propia o el ejemplar ya no sirve
     */
    public function aprobar(SolicitudLectura $solicitud, Usuario $actor): SolicitudLectura
    {
        return DB::transaction(function () use ($solicitud, $actor): SolicitudLectura {
            $bloqueada = $this->bloquearSolicitud($solicitud);

            if (! $bloqueada->puedeRevisarse()) {
                throw new ExcepcionReglaNegocio(
                    'estado',
                    'Solo una solicitud en revisión puede aprobarse.'
                );
            }

            if ((int) $bloqueada->lector_id === (int) $actor->getKey()) {
                throw new ExcepcionReglaNegocio(
                    'solicitud',
                    'Nadie puede aprobar su propia solicitud de lectura.'
                );
            }

            $lector = $this->bloquearLectorPorId((int) $bloqueada->lector_id);
            $libro = $this->bloquearLibroPorId((int) $bloqueada->libro_id);
            $ejemplar = $this->bloquearEjemplarPorId((int) $bloqueada->ejemplar_id);

            $this->validarLector($lector);
            $this->validarLibroEjemplar($libro, $ejemplar);
            $this->validarCupo($lector, (int) $bloqueada->getKey());

            $revisadaEn = now();

            $bloqueada->update([
                'estado' => SolicitudLectura::ESTADO_APROBADA,
                'revisado_por_id' => $actor->getKey(),
                'revisada_en' => $revisadaEn,
            ]);

            activity()
                ->performedOn($bloqueada)
                ->causedBy($actor)
                ->withProperties([
                    'estado' => SolicitudLectura::ESTADO_APROBADA,
                    'revisada_en' => $revisadaEn->toIso8601String(),
                ])
                ->log('Solicitud de lectura aprobada por el Bibliotecario (Frente 4).');

            return $bloqueada->refresh();
        });
    }

    /**
     * Rechaza una solicitud en revisión con motivo obligatorio.
     *
     * @throws ExcepcionReglaNegocio si la solicitud no es revisable, es propia o falta el motivo
     */
    public function rechazar(SolicitudLectura $solicitud, Usuario $actor, string $motivo): SolicitudLectura
    {
        $motivo = trim($motivo);

        if (mb_strlen($motivo) < self::MOTIVO_MINIMO) {
            throw new ExcepcionReglaNegocio(
                'motivo_rechazo',
                'El motivo del rechazo debe tener al menos '.self::MOTIVO_MINIMO.' caracteres.'
            );
        }

        return DB::transaction(function () use ($solicitud, $actor, $motivo): SolicitudLectura {
            $bloqueada = $this->bloquearSolicitud($solicitud);

            if (! $bloqueada->puedeRevisarse()) {
                throw new ExcepcionReglaNegocio(
                    'estado',
                    'Solo una solicitud en revisión puede rechazarse.'
                );
            }

            if ((int) $bloqueada->lector_id === (int) $actor->getKey()) {
                throw new ExcepcionReglaNegocio(
                    'solicitud',
                    'Nadie puede rechazar su propia solicitud de lectura.'
                );
            }

            $revisadaEn = now();

            $bloqueada->update([
                'estado' => SolicitudLectura::ESTADO_RECHAZADA,
                'motivo_rechazo' => $motivo,
                'revisado_por_id' => $actor->getKey(),
                'revisada_en' => $revisadaEn,
            ]);

            activity()
                ->performedOn($bloqueada)
                ->causedBy($actor)
                ->withProperties([
                    'estado' => SolicitudLectura::ESTADO_RECHAZADA,
                    'motivo_rechazo' => $motivo,
                    'revisada_en' => $revisadaEn->toIso8601String(),
                ])
                ->log('Solicitud de lectura rechazada por el Bibliotecario (Frente 4).');

            return $bloqueada->refresh();
        });
    }

    /**
     * Entrega el ejemplar de una solicitud aprobada y crea la lectura en sala.
     *
     * @throws ExcepcionReglaNegocio si la solicitud no está aprobada o la lectura ya existe
     */
    public function entregar(SolicitudLectura $solicitud, Usuario $actor): SolicitudLectura
    {
        return DB::transaction(function () use ($solicitud, $actor): SolicitudLectura {
            $bloqueada = $this->bloquearSolicitud($solicitud);

            if ($bloqueada->lectura_id !== null) {
                throw new ExcepcionReglaNegocio(
                    'lectura_id',
                    'La solicitud ya tiene una lectura asociada.'
                );
            }

            if (! $bloqueada->estaAprobada()) {
                throw new ExcepcionReglaNegocio(
                    'estado',
                    'Solo una solicitud aprobada puede entregarse.'
                );
            }

            $lector = $this->bloquearLectorPorId((int) $bloqueada->lector_id);
            $libro = $this->bloquearLibroPorId((int) $bloqueada->libro_id);
            $ejemplar = $this->bloquearEjemplarPorId((int) $bloqueada->ejemplar_id);

            $this->validarLector($lector);
            $this->validarLibroEjemplar($libro, $ejemplar);

            /** @var ServicioLecturas $servicioLecturas */
            $servicioLecturas = app(ServicioLecturas::class);

            $lectura = $servicioLecturas->registrar($lector, $ejemplar, $actor);

            $entregadaEn = now();

            $bloqueada->update([
                'estado' => SolicitudLectura::ESTADO_ENTREGADA,
                'entregada_en' => $entregadaEn,
                'lectura_id' => $lectura->getKey(),
            ]);

            activity()
                ->performedOn($bloqueada)
                ->causedBy($actor)
                ->withProperties([
                    'estado' => SolicitudLectura::ESTADO_ENTREGADA,
                    'lectura_id' => $lectura->getKey(),
                    'entregada_en' => $entregadaEn->toIso8601String(),
                ])
                ->log('Solicitud de lectura entregada como lectura en sala (Frente 4).');

            return $bloqueada->refresh();
        });
    }

    /**
     * Rechaza las solicitudes pendientes de un lector sancionado.
     *
     * `ServicioSanciones::aplicar()` invoca este método dentro de su propia
     * transacción cuando la regla retira `leer_en_sala`: las solicitudes en
     * revisión se rechazan siempre y las aprobadas también, porque el permiso
     * ya no puede ejercerse.
     *
     * @return int número de solicitudes rechazadas
     */
    public function rechazarPorSancion(Usuario $lector, string $motivo, bool $incluirAprobadas = true): int
    {
        $motivo = trim($motivo);
        $estados = $incluirAprobadas
            ? [SolicitudLectura::ESTADO_EN_REVISION, SolicitudLectura::ESTADO_APROBADA]
            : [SolicitudLectura::ESTADO_EN_REVISION];

        return DB::transaction(function () use ($lector, $motivo, $estados): int {
            $solicitudes = SolicitudLectura::query()
                ->where('lector_id', $lector->getKey())
                ->whereIn('estado', $estados)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $revisadaEn = now();

            foreach ($solicitudes as $solicitud) {
                $solicitud->update([
                    'estado' => SolicitudLectura::ESTADO_RECHAZADA,
                    'motivo_rechazo' => $motivo,
                    'revisado_por_id' => null,
                    'revisada_en' => $revisadaEn,
                ]);

                activity()
                    ->performedOn($solicitud)
                    ->withProperties([
                        'estado' => SolicitudLectura::ESTADO_RECHAZADA,
                        'motivo_rechazo' => $motivo,
                        'origen' => 'sancion',
                        'revisada_en' => $revisadaEn->toIso8601String(),
                    ])
                    ->log('Solicitud de lectura rechazada por una sanción vigente (RF-20).');
            }

            return $solicitudes->count();
        });
    }

    /**
     * @throws ExcepcionReglaNegocio si el lector no puede solicitar lectura en sala
     */
    private function validarLector(Usuario $lector): void
    {
        if ($lector->estado !== Usuario::ESTADO_ACTIVA) {
            throw new ExcepcionReglaNegocio(
                'lector_id',
                'El lector no existe o su cuenta está deshabilitada.'
            );
        }

        if ($lector->tieneRestriccionActiva('leer_en_sala')) {
            throw new ExcepcionReglaNegocio(
                'lector_id',
                'El lector tiene una sanción vigente que restringe la lectura en sala.'
            );
        }

        if (! $lector->tienePermiso('leer_en_sala')) {
            throw new ExcepcionReglaNegocio(
                'lector_id',
                'El lector no tiene habilitada la lectura en sala.'
            );
        }
    }

    /**
     * @throws ExcepcionReglaNegocio si el ejemplar no sirve para el libro solicitado
     */
    private function validarLibroEjemplar(Libro $libro, Ejemplar $ejemplar): void
    {
        if ((int) $ejemplar->libro_id !== (int) $libro->getKey()) {
            throw new ExcepcionReglaNegocio(
                'ejemplar_id',
                'El ejemplar no pertenece al libro seleccionado.'
            );
        }

        if ($ejemplar->estado_operativo !== Ejemplar::ESTADO_ACTIVO) {
            throw new ExcepcionReglaNegocio(
                'ejemplar_id',
                'El ejemplar no está operativo para lectura en sala.'
            );
        }

        if ($ejemplar->es_restringido) {
            throw new ExcepcionReglaNegocio(
                'ejemplar_id',
                'El ejemplar es restringido y no puede solicitarse para lectura en sala.'
            );
        }

        if (! $ejemplar->estaDisponible()) {
            throw new ExcepcionReglaNegocio(
                'ejemplar_id',
                'El libro no tiene un ejemplar disponible en buen estado.'
            );
        }
    }

    /**
     * @throws ExcepcionReglaNegocio si el lector ya tiene una solicitud activa de ese ejemplar
     */
    private function validarSolicitudDuplicada(Usuario $lector, Ejemplar $ejemplar): void
    {
        $existe = SolicitudLectura::query()
            ->where('lector_id', $lector->getKey())
            ->where('ejemplar_id', $ejemplar->getKey())
            ->activas()
            ->exists();

        if ($existe) {
            throw new ExcepcionReglaNegocio(
                'ejemplar_id',
                'Ya existe una solicitud activa de este lector para el ejemplar seleccionado.'
            );
        }
    }

    /**
     * Exige que lecturas activas más solicitudes activas no lleguen al límite.
     *
     * @throws ExcepcionReglaNegocio si el lector alcanzó el máximo
     */
    private function validarCupo(Usuario $lector, ?int $excluirSolicitudId = null): void
    {
        $lecturasActivas = Lectura::query()
            ->where('lector_id', $lector->getKey())
            ->whereNull('finalizada_en')
            ->count();

        $solicitudesActivas = SolicitudLectura::query()
            ->where('lector_id', $lector->getKey())
            ->activas()
            ->when(
                $excluirSolicitudId !== null,
                static fn (Builder $query): Builder => $query->whereKeyNot($excluirSolicitudId)
            )
            ->count();

        if ($lecturasActivas + $solicitudesActivas >= self::MAX_LECTURAS) {
            throw new ExcepcionReglaNegocio(
                'lector_id',
                sprintf(
                    'Ha alcanzado el máximo de %d lecturas activas. Para solicitar otro libro, debe devolver al menos uno.',
                    self::MAX_LECTURAS
                )
            );
        }
    }

    /**
     * @throws ExcepcionReglaNegocio si la solicitud no existe
     */
    private function bloquearSolicitud(SolicitudLectura $solicitud): SolicitudLectura
    {
        /** @var SolicitudLectura|null $bloqueada */
        $bloqueada = SolicitudLectura::query()
            ->whereKey($solicitud->getKey())
            ->lockForUpdate()
            ->first();

        if ($bloqueada === null) {
            throw new ExcepcionReglaNegocio('solicitud', 'La solicitud ya no existe.');
        }

        return $bloqueada;
    }

    private function bloquearLector(Usuario $lector): Usuario
    {
        return $this->bloquearLectorPorId((int) $lector->getKey());
    }

    /**
     * @throws ExcepcionReglaNegocio si el lector no existe o está deshabilitado
     */
    private function bloquearLectorPorId(int $lectorId): Usuario
    {
        /** @var Usuario|null $bloqueado */
        $bloqueado = Usuario::query()
            ->whereKey($lectorId)
            ->lockForUpdate()
            ->first();

        if ($bloqueado === null || $bloqueado->estado !== Usuario::ESTADO_ACTIVA) {
            throw new ExcepcionReglaNegocio(
                'lector_id',
                'El lector no existe o su cuenta está deshabilitada.'
            );
        }

        return $bloqueado;
    }

    private function bloquearLibro(Libro $libro): Libro
    {
        return $this->bloquearLibroPorId((int) $libro->getKey());
    }

    /**
     * @throws ExcepcionReglaNegocio si el libro no existe
     */
    private function bloquearLibroPorId(int $libroId): Libro
    {
        /** @var Libro|null $bloqueado */
        $bloqueado = Libro::query()
            ->whereKey($libroId)
            ->lockForUpdate()
            ->first();

        if ($bloqueado === null) {
            throw new ExcepcionReglaNegocio('libro_id', 'El libro no existe.');
        }

        return $bloqueado;
    }

    private function bloquearEjemplar(Ejemplar $ejemplar): Ejemplar
    {
        return $this->bloquearEjemplarPorId((int) $ejemplar->getKey());
    }

    /**
     * @throws ExcepcionReglaNegocio si el ejemplar no existe
     */
    private function bloquearEjemplarPorId(int $ejemplarId): Ejemplar
    {
        /** @var Ejemplar|null $bloqueado */
        $bloqueado = Ejemplar::query()
            ->whereKey($ejemplarId)
            ->lockForUpdate()
            ->first();

        if ($bloqueado === null) {
            throw new ExcepcionReglaNegocio('ejemplar_id', 'El ejemplar no existe.');
        }

        return $bloqueado;
    }

    private function esColisionDeSolicitudActiva(QueryException $exception): bool
    {
        $sqlState = (string) ($exception->errorInfo[0] ?? '');
        $message = $exception->getMessage();

        if (! in_array($sqlState, ['23000', '23505'], true)
            && ! str_contains($message, 'solicitudes_lectura')) {
            return false;
        }

        return str_contains($message, 'solicitudes_lectura_activa')
            || str_contains($message, 'solicitudes_lectura.lector_id')
            || str_contains($message, 'solicitudes_lectura.ejemplar_id');
    }
}
