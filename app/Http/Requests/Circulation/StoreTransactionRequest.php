<?php

namespace App\Http\Requests\Circulation;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Esqueleto preparatorio para el flujo de creación de transacciones.
 * Reglas completas (type, code autogenerado, reading_desk, fechas,
 * details y estados) se completan en el Micro-paso 2.
 */
class StoreTransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // Reservado para Micro-paso 2: type, donor_id, reading_desk,
            // transaction_date, due_date, details, etc.
        ];
    }
}
