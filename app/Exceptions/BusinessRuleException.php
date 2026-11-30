<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/**
 * Violación de una regla de negocio recuperable desde la UI.
 *
 * El controlador la convierte en `ValidationException` (HTTP 422) asociada al
 * campo indicado, de modo que el formulario muestre el mensaje junto al dato.
 */
class BusinessRuleException extends RuntimeException
{
    public function __construct(
        public readonly string $field,
        string $message
    ) {
        parent::__construct($message);
    }
}
