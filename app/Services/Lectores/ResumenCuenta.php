<?php

declare(strict_types=1);

namespace App\Services\Lectores;

use App\Models\Usuario;

/**
 * Resumen accionable de la cuenta (Frente 7B).
 *
 * La vista de Inicio recibe este objeto ya resuelto y solo presenta datos:
 * estado de sanción, contadores del rol y procesos por módulo.
 */
final class ResumenCuenta
{
    /**
     * @param  array<int, ResumenModulo>  $modulos
     */
    public function __construct(
        public readonly Usuario $usuario,
        public readonly bool $sancionado,
        public readonly int $sancionesActivas,
        public readonly ?int $diasSuspensionRestantes,
        public readonly bool $bloqueoDefinitivo,
        public readonly array $modulos,
        public readonly int $lecturasActivas,
        public readonly int $solicitudesPendientes,
    ) {}

    public function tieneSuspensionTemporal(): bool
    {
        return $this->diasSuspensionRestantes !== null;
    }

    /**
     * Etiqueta corta del estado disciplinario para la tarjeta.
     */
    public function etiquetaSancion(): string
    {
        if ($this->bloqueoDefinitivo) {
            return 'Bloqueo definitivo';
        }

        if ($this->diasSuspensionRestantes !== null) {
            $dias = $this->diasSuspensionRestantes;

            return $dias === 1
                ? 'Suspendido por 1 día'
                : "Suspendido por {$dias} días";
        }

        return $this->sancionado ? 'Sancionado' : 'Sin sanciones';
    }

    /**
     * Tono semántico del estado disciplinario (success | warning | danger).
     */
    public function tonoSancion(): string
    {
        if ($this->bloqueoDefinitivo) {
            return 'danger';
        }

        if ($this->diasSuspensionRestantes !== null) {
            return 'warning';
        }

        return $this->sancionado ? 'danger' : 'success';
    }

    /**
     * Suma de procesos que siguen abiertos o esperando decisión.
     */
    public function totalEnProceso(): int
    {
        return array_sum(array_map(
            static fn (ResumenModulo $modulo): int => $modulo->enProceso(),
            $this->modulos,
        ));
    }

    /**
     * Módulos con al menos un proceso abierto, en el orden recibido.
     *
     * @return array<int, ResumenModulo>
     */
    public function modulosConProcesos(): array
    {
        return array_values(array_filter(
            $this->modulos,
            static fn (ResumenModulo $modulo): bool => $modulo->enProceso() > 0,
        ));
    }

    /**
     * Contadores visibles en la tarjeta; el resto se consulta en la campana.
     *
     * El primer módulo es el contador principal del rol —lecturas para el
     * Lector, solicitudes para el personal— y se muestra siempre, incluso en
     * cero, para que la tarjeta diga algo aunque no haya procesos abiertos.
     * Después entran hasta completar el límite los módulos con procesos.
     *
     * @return array<int, ResumenModulo>
     */
    public function contadoresVisibles(int $limite = 3): array
    {
        if ($this->modulos === [] || $limite < 1) {
            return [];
        }

        $visibles = [$this->modulos[0]];

        foreach (array_slice($this->modulos, 1) as $modulo) {
            if (count($visibles) >= $limite) {
                break;
            }

            if ($modulo->enProceso() > 0) {
                $visibles[] = $modulo;
            }
        }

        return $visibles;
    }

    /**
     * Módulos con procesos abiertos que ya no caben en la tarjeta.
     *
     * @return array<int, ResumenModulo>
     */
    public function contadoresOcultos(int $limite = 3): array
    {
        $visibles = $this->contadoresVisibles($limite);

        return array_values(array_filter(
            $this->modulos,
            static fn (ResumenModulo $modulo): bool => $modulo->enProceso() > 0
                && ! in_array($modulo, $visibles, true),
        ));
    }
}
