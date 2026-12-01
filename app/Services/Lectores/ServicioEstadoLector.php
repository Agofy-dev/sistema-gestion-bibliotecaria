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
    public function estadoDe(Usuario $usuario): EstadoLector
    {
        $usuario->loadMissing('rol');

        $sancionesActivas = Sancion::query()
            ->with(['permisos', 'incidencia'])
            ->whereHas('incidencia', function ($incidencia) use ($usuario): void {
                $incidencia->where('lector_id', $usuario->getKey());
            })
            ->where('estado', Sancion::ESTADO_VIGENTE)
            ->orderByDesc('aplicada_en')
            ->orderByDesc('id')
            ->get();

        $historialSanciones = Sancion::query()
            ->with(['permisos', 'incidencia'])
            ->whereHas('incidencia', function ($incidencia) use ($usuario): void {
                $incidencia->where('lector_id', $usuario->getKey());
            })
            ->where('estado', '!=', Sancion::ESTADO_VIGENTE)
            ->orderByDesc('aplicada_en')
            ->orderByDesc('id')
            ->limit(10)
            ->get();

        $lecturaActiva = Lectura::query()
            ->activas()
            ->with(['ejemplar.libro', 'registradoPor'])
            ->where('lector_id', $usuario->getKey())
            ->orderByDesc('iniciada_en')
            ->first();

        $lecturasRecientes = Lectura::query()
            ->finalizadas()
            ->with(['ejemplar.libro'])
            ->where('lector_id', $usuario->getKey())
            ->orderByDesc('finalizada_en')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        $restricciones = Permiso::query()
            ->whereIn('codigo', $usuario->restriccionesActivas())
            ->orderBy('codigo')
            ->get();

        return new EstadoLector(
            usuario: $usuario,
            sancionesActivas: $sancionesActivas,
            historialSanciones: $historialSanciones,
            lecturaActiva: $lecturaActiva,
            lecturasRecientes: $lecturasRecientes,
            restricciones: $restricciones,
        );
    }
}
