<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\ExcepcionReglaNegocio;
use App\Models\Ejemplar;
use App\Models\Lectura;
use App\Models\Usuario;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Registro y cierre de lecturas en sala (RN-01…RN-07).
 *
 * `register()` es el único punto que crea lecturas; `finalize()` delega en
 * `InspectionService` porque no existe finalización sin inspección (RN-04).
 */
class ReadingService
{
    /**
     * Registra una lectura en sala.
     *
     * @throws ExcepcionReglaNegocio si el lector o el ejemplar no pueden usarse
     */
    public function register(Usuario $reader, Ejemplar $ejemplar, Usuario $registeredBy): Lectura
    {
        try {
            return DB::transaction(function () use ($reader, $ejemplar, $registeredBy): Lectura {
                /** @var Usuario|null $lockedReader */
                $lockedReader = Usuario::query()
                    ->whereKey($reader->getKey())
                    ->lockForUpdate()
                    ->first();

                /** @var Ejemplar|null $lockedCopy */
                $lockedCopy = Ejemplar::query()
                    ->whereKey($ejemplar->getKey())
                    ->lockForUpdate()
                    ->first();

                if ($lockedReader === null || $lockedReader->estado !== Usuario::ESTADO_ACTIVA) {
                    throw new ExcepcionReglaNegocio(
                        'lector_id',
                        'El lector no existe o su cuenta está deshabilitada.'
                    );
                }

                if ($lockedReader->tieneRestriccionActiva('leer_en_sala')) {
                    throw new ExcepcionReglaNegocio(
                        'lector_id',
                        'El lector tiene una sanción vigente que restringe la lectura en sala (RF-20).'
                    );
                }

                if (! $lockedReader->tienePermiso('leer_en_sala')) {
                    throw new ExcepcionReglaNegocio(
                        'lector_id',
                        'El lector no tiene habilitada la lectura en sala.'
                    );
                }

                if ($lockedCopy === null) {
                    throw new ExcepcionReglaNegocio('ejemplar_id', 'El ejemplar no existe.');
                }

                if ($lockedCopy->estado_operativo !== Ejemplar::ESTADO_ACTIVO) {
                    throw new ExcepcionReglaNegocio(
                        'ejemplar_id',
                        'El ejemplar no está operativo para lectura en sala.'
                    );
                }

                if ($this->tieneLecturaActivaForReader($lockedReader)) {
                    throw new ExcepcionReglaNegocio(
                        'lector_id',
                        'El lector ya tiene una lectura en sala activa. Debe finalizarla antes de registrar otra (RN-02).'
                    );
                }

                if ($this->tieneLecturaActivaForCopy($lockedCopy)) {
                    throw new ExcepcionReglaNegocio(
                        'ejemplar_id',
                        'El ejemplar está siendo usado en otra lectura activa.'
                    );
                }

                if ($lockedCopy->es_restringido && ! $registeredBy->tieneRol('director')) {
                    abort(403, 'Solo el Director puede registrar lecturas de ejemplares restringidos (RN-06).');
                }

                $reading = Lectura::create([
                    'lector_id' => $lockedReader->id,
                    'ejemplar_id' => $lockedCopy->id,
                    'registrado_por_id' => $registeredBy->id,
                    'iniciada_en' => now(),
                    'finalizada_en' => null,
                ]);

                if ($lockedCopy->es_restringido) {
                    activity()
                        ->performedOn($reading)
                        ->causedBy($registeredBy)
                        ->withProperties([
                            'lector_id' => $lockedReader->id,
                            'ejemplar_id' => $lockedCopy->id,
                            'registered_at' => $reading->iniciada_en?->toIso8601String(),
                            'restricted' => true,
                        ])
                        ->log('Lectura en sala de ejemplar restringido registrada por el Director (RN-07).');
                }

                return $reading;
            });
        } catch (QueryException $exception) {
            // Carrera entre dos peticiones: los índices únicos parciales son la
            // última defensa de RN-02.
            if ($this->isActiveReadingCollision($exception)) {
                throw new ExcepcionReglaNegocio(
                    'ejemplar_id',
                    'Ya existe una lectura activa para este lector o ejemplar (RN-02).'
                );
            }

            throw $exception;
        }
    }

    /**
     * Finaliza la lectura con la inspección física obligatoria (RN-04).
     *
     * @param array{result: string, observaciones?: string|null} $inspection
     */
    public function finalize(Lectura $reading, Usuario $actor, array $inspection): Lectura
    {
        /** @var InspectionService $inspections */
        $inspections = app(InspectionService::class);

        $inspections->inspect(
            $reading,
            $actor,
            $inspection['resultado'],
            $inspection['observaciones'] ?? null
        );

        return $reading->refresh();
    }

    private function tieneLecturaActivaForReader(Usuario $reader): bool
    {
        return Lectura::query()
            ->where('lector_id', $reader->id)
            ->whereNull('finalizada_en')
            ->exists();
    }

    private function tieneLecturaActivaForCopy(Ejemplar $ejemplar): bool
    {
        return Lectura::query()
            ->where('ejemplar_id', $ejemplar->id)
            ->whereNull('finalizada_en')
            ->exists();
    }

    private function isActiveReadingCollision(QueryException $exception): bool
    {
        $sqlState = (string) ($exception->errorInfo[0] ?? '');
        $message = $exception->getMessage();

        if (! in_array($sqlState, ['23000', '23505'], true)
            && ! str_contains($message, 'lecturas_')) {
            return false;
        }

        return str_contains($message, 'lecturas_lector_activa')
            || str_contains($message, 'lecturas_ejemplar_activo')
            || str_contains($message, 'lecturas.lector_id')
            || str_contains($message, 'lecturas.ejemplar_id');
    }
}
