<?php

declare(strict_types=1);

namespace App\Services\Lectores;

use App\Models\Permiso;
use App\Models\Lectura;
use App\Models\Sancion;
use App\Models\Usuario;

/**
 * CU-07 · Estado de un lector frente a la biblioteca.
 *
 * Consulta únicamente datos del usuario recibido: el controlador decide si es
 * `auth()->user()` (Mi estado) o un lector seleccionado por el personal.
 */
final class ServicioEstadoLector
{
    public function for(Usuario $user): EstadoLector
    {
        $user->loadMissing('rol');

        $activeSanctions = Sancion::query()
            ->with(['permisos', 'incidencia'])
            ->whereHas('incidencia', function ($incidencia) use ($user): void {
                $incidencia->where('lector_id', $user->getKey());
            })
            ->where('estado', Sancion::ESTADO_VIGENTE)
            ->orderByDesc('aplicada_en')
            ->orderByDesc('id')
            ->get();

        $sanctionHistory = Sancion::query()
            ->with(['permisos', 'incidencia'])
            ->whereHas('incidencia', function ($incidencia) use ($user): void {
                $incidencia->where('lector_id', $user->getKey());
            })
            ->where('estado', '!=', Sancion::ESTADO_VIGENTE)
            ->orderByDesc('aplicada_en')
            ->orderByDesc('id')
            ->limit(10)
            ->get();

        $activeReading = Lectura::query()
            ->activas()
            ->with(['ejemplar.libro', 'registradoPor'])
            ->where('lector_id', $user->getKey())
            ->orderByDesc('iniciada_en')
            ->first();

        $recentReadings = Lectura::query()
            ->finalizadas()
            ->with(['ejemplar.libro'])
            ->where('lector_id', $user->getKey())
            ->orderByDesc('finalizada_en')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        $restrictions = Permiso::query()
            ->whereIn('codigo', $user->restriccionesActivas())
            ->orderBy('codigo')
            ->get();

        return new EstadoLector(
            user: $user,
            activeSanctions: $activeSanctions,
            sanctionHistory: $sanctionHistory,
            activeReading: $activeReading,
            recentReadings: $recentReadings,
            restrictions: $restrictions,
        );
    }
}
