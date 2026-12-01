<?php

declare(strict_types=1);

namespace App\Services\Historial;

/**
 * Fila normalizada del historial (CU-19).
 *
 * Sirve tanto a la tabla paginada como a la exportación: la vista no necesita
 * conocer el modelo de origen y el exportador reutiliza los mismos datos.
 */
final class EntradaHistorial
{
    /**
     * @param  array<int, array{campo: string, etiqueta: string, antiguo: string, nuevo: string}>  $cambios
     */
    public function __construct(
        public readonly string $fecha,
        public readonly string $categoria,
        public readonly string $titulo,
        public readonly string $detalle,
        public readonly string $actor,
        public readonly ?string $url,
        public readonly string $varianteEtiqueta,
        public readonly string $etiqueta,
        public readonly array $cambios = [],
    ) {}
}
