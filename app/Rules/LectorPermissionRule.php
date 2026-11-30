<?php

declare(strict_types=1);

namespace App\Rules;

use App\Models\Permission;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Solo acepta permisos de nivel Lector (RF-20, RF-21).
 *
 * Una regla de sanción no puede restringir facultades del personal: la sanción
 * recae sobre el Lector y solo mueve los cinco permisos de su nivel. El valor
 * validado es el id del permiso.
 */
class LectorPermissionRule implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_numeric($value)) {
            $fail('El permiso restringido seleccionado no es válido.');

            return;
        }

        $isLector = Permission::query()
            ->whereKey((int) $value)
            ->whereIn('codigo', Permission::LECTOR_PERMISSIONS)
            ->exists();

        if (! $isLector) {
            $fail('Solo pueden restringirse permisos de nivel Lector.');
        }
    }
}
