<?php

declare(strict_types=1);

namespace App\Services\Lectores;

/**
 * Procesos de un módulo ya contados para la tarjeta «Su cuenta» (Frente 7B).
 *
 * Cada módulo reparte sus registros en tres cubos según el significado del
 * negocio:
 *
 *   - activos: en curso o con efecto vigente (lecturas abiertas, sanciones
 *     VIGENTES).
 *   - pendientes: esperan una decisión o una entrega (solicitudes EN_REVISION
 *     o APROBADAS, incidencias PENDIENTES).
 *   - finalizados: ciclo cerrado (lecturas finalizadas, solicitudes RECHAZADAS
 *     o ENTREGADAS, incidencias SANCIONADA/SIN_SANCION, sanciones CUMPLIDA o
 *     LEVANTADA).
 *
 * Las etiquetas son opcionales: si un cubo no aplica al módulo, se pasa `null`
 * y la vista lo omite para no mostrar «Pendientes: 0» donde no existe tal paso.
 */
final class ResumenModulo
{
    public function __construct(
        public readonly string $clave,
        public readonly string $etiqueta,
        public readonly int $activos,
        public readonly int $pendientes,
        public readonly int $finalizados,
        public readonly string $url,
        public readonly string $textoProceso,
        public readonly ?string $etiquetaActivos = null,
        public readonly ?string $etiquetaPendientes = null,
        public readonly ?string $etiquetaFinalizados = null,
    ) {}

    /**
     * Procesos que todavía requieren seguimiento (activos + pendientes).
     */
    public function enProceso(): int
    {
        return $this->activos + $this->pendientes;
    }

    public function total(): int
    {
        return $this->enProceso() + $this->finalizados;
    }

    /**
     * Filas del detalle que la campana despliega, sin cubos no aplicables.
     *
     * @return array<int, array{etiqueta: string, valor: int}>
     */
    public function detalle(): array
    {
        $filas = [];

        foreach ([
            [$this->etiquetaActivos, $this->activos],
            [$this->etiquetaPendientes, $this->pendientes],
            [$this->etiquetaFinalizados, $this->finalizados],
        ] as [$etiqueta, $valor]) {
            if ($etiqueta === null) {
                continue;
            }

            $filas[] = ['etiqueta' => $etiqueta, 'valor' => $valor];
        }

        return $filas;
    }
}
