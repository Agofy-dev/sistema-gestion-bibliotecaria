<?php

declare(strict_types=1);

namespace App\Services\Readers;

use App\Models\Permission;
use App\Models\Reading;
use App\Models\Sanction;
use App\Models\User;

/**
 * CU-07 · Estado de un lector frente a la biblioteca.
 *
 * Consulta únicamente datos del usuario recibido: el controlador decide si es
 * `auth()->user()` (Mi estado) o un lector seleccionado por el personal.
 */
final class ReaderStatusService
{
    public function for(User $user): ReaderStatus
    {
        $user->loadMissing('role');

        $activeSanctions = Sanction::query()
            ->with(['permissions', 'incident'])
            ->whereHas('incident', function ($incident) use ($user): void {
                $incident->where('lector_id', $user->getKey());
            })
            ->where('estado', Sanction::STATUS_VIGENTE)
            ->orderByDesc('aplicada_en')
            ->orderByDesc('id')
            ->get();

        $sanctionHistory = Sanction::query()
            ->with(['permissions', 'incident'])
            ->whereHas('incident', function ($incident) use ($user): void {
                $incident->where('lector_id', $user->getKey());
            })
            ->where('estado', '!=', Sanction::STATUS_VIGENTE)
            ->orderByDesc('aplicada_en')
            ->orderByDesc('id')
            ->limit(10)
            ->get();

        $activeReading = Reading::query()
            ->active()
            ->with(['bookCopy.book', 'registeredBy'])
            ->where('lector_id', $user->getKey())
            ->orderByDesc('iniciada_en')
            ->first();

        $recentReadings = Reading::query()
            ->finalized()
            ->with(['bookCopy.book'])
            ->where('lector_id', $user->getKey())
            ->orderByDesc('finalizada_en')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        $restrictions = Permission::query()
            ->whereIn('codigo', $user->activeRestrictions())
            ->orderBy('codigo')
            ->get();

        return new ReaderStatus(
            user: $user,
            activeSanctions: $activeSanctions,
            sanctionHistory: $sanctionHistory,
            activeReading: $activeReading,
            recentReadings: $recentReadings,
            restrictions: $restrictions,
        );
    }
}
