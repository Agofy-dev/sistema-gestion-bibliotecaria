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
                $incident->where('reader_user_id', $user->getKey());
            })
            ->where('status', Sanction::STATUS_VIGENTE)
            ->orderByDesc('applied_at')
            ->orderByDesc('id')
            ->get();

        $sanctionHistory = Sanction::query()
            ->with(['permissions', 'incident'])
            ->whereHas('incident', function ($incident) use ($user): void {
                $incident->where('reader_user_id', $user->getKey());
            })
            ->where('status', '!=', Sanction::STATUS_VIGENTE)
            ->orderByDesc('applied_at')
            ->orderByDesc('id')
            ->limit(10)
            ->get();

        $activeReading = Reading::query()
            ->active()
            ->with(['bookCopy.book', 'registeredBy'])
            ->where('reader_user_id', $user->getKey())
            ->orderByDesc('started_at')
            ->first();

        $recentReadings = Reading::query()
            ->finalized()
            ->with(['bookCopy.book'])
            ->where('reader_user_id', $user->getKey())
            ->orderByDesc('finalized_at')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        $restrictions = Permission::query()
            ->whereIn('name', $user->activeRestrictions())
            ->orderBy('name')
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
