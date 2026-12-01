<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\BookCopy;
use App\Models\Reading;
use App\Models\User;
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
     * @throws BusinessRuleException si el lector o el ejemplar no pueden usarse
     */
    public function register(User $reader, BookCopy $copy, User $registeredBy): Reading
    {
        try {
            return DB::transaction(function () use ($reader, $copy, $registeredBy): Reading {
                /** @var User|null $lockedReader */
                $lockedReader = User::query()
                    ->whereKey($reader->getKey())
                    ->lockForUpdate()
                    ->first();

                /** @var BookCopy|null $lockedCopy */
                $lockedCopy = BookCopy::query()
                    ->whereKey($copy->getKey())
                    ->lockForUpdate()
                    ->first();

                if ($lockedReader === null || $lockedReader->status !== User::STATUS_ACTIVA) {
                    throw new BusinessRuleException(
                        'reader_user_id',
                        'El lector no existe o su cuenta está deshabilitada.'
                    );
                }

                if ($lockedReader->hasActiveRestriction('read_in_room')) {
                    throw new BusinessRuleException(
                        'reader_user_id',
                        'El lector tiene una sanción vigente que restringe la lectura en sala (RF-20).'
                    );
                }

                if (! $lockedReader->hasPermission('read_in_room')) {
                    throw new BusinessRuleException(
                        'reader_user_id',
                        'El lector no tiene habilitada la lectura en sala.'
                    );
                }

                if ($lockedCopy === null) {
                    throw new BusinessRuleException('book_copy_id', 'El ejemplar no existe.');
                }

                if ($lockedCopy->operational_status !== BookCopy::STATUS_ACTIVO) {
                    throw new BusinessRuleException(
                        'book_copy_id',
                        'El ejemplar no está operativo para lectura en sala.'
                    );
                }

                if ($this->hasActiveReadingForReader($lockedReader)) {
                    throw new BusinessRuleException(
                        'reader_user_id',
                        'El lector ya tiene una lectura en sala activa. Debe finalizarla antes de registrar otra (RN-02).'
                    );
                }

                if ($this->hasActiveReadingForCopy($lockedCopy)) {
                    throw new BusinessRuleException(
                        'book_copy_id',
                        'El ejemplar está siendo usado en otra lectura activa.'
                    );
                }

                if ($lockedCopy->is_restricted && ! $registeredBy->hasRole('director')) {
                    abort(403, 'Solo el Director puede registrar lecturas de ejemplares restringidos (RN-06).');
                }

                $reading = Reading::create([
                    'reader_user_id' => $lockedReader->id,
                    'book_copy_id' => $lockedCopy->id,
                    'registered_by_user_id' => $registeredBy->id,
                    'started_at' => now(),
                    'finalized_at' => null,
                ]);

                if ($lockedCopy->is_restricted) {
                    activity()
                        ->performedOn($reading)
                        ->causedBy($registeredBy)
                        ->withProperties([
                            'reader_user_id' => $lockedReader->id,
                            'book_copy_id' => $lockedCopy->id,
                            'registered_at' => $reading->started_at?->toIso8601String(),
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
                throw new BusinessRuleException(
                    'book_copy_id',
                    'Ya existe una lectura activa para este lector o ejemplar (RN-02).'
                );
            }

            throw $exception;
        }
    }

    /**
     * Finaliza la lectura con la inspección física obligatoria (RN-04).
     *
     * @param array{result: string, observations?: string|null} $inspection
     */
    public function finalize(Reading $reading, User $actor, array $inspection): Reading
    {
        /** @var InspectionService $inspections */
        $inspections = app(InspectionService::class);

        $inspections->inspect(
            $reading,
            $actor,
            $inspection['result'],
            $inspection['observations'] ?? null
        );

        return $reading->refresh();
    }

    private function hasActiveReadingForReader(User $reader): bool
    {
        return Reading::query()
            ->where('reader_user_id', $reader->id)
            ->whereNull('finalized_at')
            ->exists();
    }

    private function hasActiveReadingForCopy(BookCopy $copy): bool
    {
        return Reading::query()
            ->where('book_copy_id', $copy->id)
            ->whereNull('finalized_at')
            ->exists();
    }

    private function isActiveReadingCollision(QueryException $exception): bool
    {
        $sqlState = (string) ($exception->errorInfo[0] ?? '');
        $message = $exception->getMessage();

        if (! in_array($sqlState, ['23000', '23505'], true)
            && ! str_contains($message, 'readings_active_')) {
            return false;
        }

        return str_contains($message, 'readings_active_reader')
            || str_contains($message, 'readings_active_copy')
            || str_contains($message, 'readings.reader_user_id')
            || str_contains($message, 'readings.book_copy_id');
    }
}
