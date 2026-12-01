<?php

declare(strict_types=1);

namespace App\Services\Readers;

use App\Models\Permiso;
use App\Models\Lectura;
use App\Models\Sanction;
use App\Models\Usuario;
use Illuminate\Support\Collection;

/**
 * Estado del lector ya resuelto (CU-07).
 *
 * La vista no consulta la base: recibe este objeto y solo presenta datos.
 */
final class ReaderStatus
{
    /**
     * @param  Collection<int, Sanction>  $activeSanctions
     * @param  Collection<int, Sanction>  $sanctionHistory
     * @param  Collection<int, Lectura>  $recentReadings
     * @param  Collection<int, Permiso>  $restrictions
     */
    public function __construct(
        public readonly Usuario $user,
        public readonly Collection $activeSanctions,
        public readonly Collection $sanctionHistory,
        public readonly ?Lectura $activeReading,
        public readonly Collection $recentReadings,
        public readonly Collection $restrictions,
    ) {}

    public function hasActiveSanctions(): bool
    {
        return $this->activeSanctions->isNotEmpty();
    }

    public function isAccountActive(): bool
    {
        return $this->user->estado !== Usuario::ESTADO_DESHABILITADA;
    }
}
