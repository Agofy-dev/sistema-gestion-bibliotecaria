<?php

declare(strict_types=1);

namespace App\Services\Lectores;

use App\Models\Permiso;
use App\Models\Lectura;
use App\Models\Sancion;
use App\Models\Usuario;
use Illuminate\Support\Collection;

/**
 * Estado del lector ya resuelto (CU-07).
 *
 * La vista no consulta la base: recibe este objeto y solo presenta datos.
 */
final class EstadoLector
{
    /**
     * @param  Collection<int, Sancion>  $sancionesActivas
     * @param  Collection<int, Sancion>  $historialSanciones
     * @param  Collection<int, Lectura>  $lecturasRecientes
     * @param  Collection<int, Permiso>  $restricciones
     */
    public function __construct(
        public readonly Usuario $usuario,
        public readonly Collection $sancionesActivas,
        public readonly Collection $historialSanciones,
        public readonly ?Lectura $lecturaActiva,
        public readonly Collection $lecturasRecientes,
        public readonly Collection $restricciones,
    ) {}

    public function tieneSancionesActivas(): bool
    {
        return $this->sancionesActivas->isNotEmpty();
    }

    public function estaCuentaActiva(): bool
    {
        return $this->usuario->estado !== Usuario::ESTADO_DESHABILITADA;
    }
}
