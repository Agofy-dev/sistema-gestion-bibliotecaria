<?php

declare(strict_types=1);

namespace App\Http\Requests\Circulation;

use App\Models\Transaction;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndexTransactionRequest extends FormRequest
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
            'search' => ['nullable', 'string', 'max:100'],
            'type' => ['nullable', 'string', Rule::in([Transaction::TYPE_PRESTAMO, Transaction::TYPE_RESERVA, Transaction::TYPE_DONACION])],
            'status' => ['nullable', 'string', Rule::in([Transaction::STATUS_ACTIVA, Transaction::STATUS_COMPLETADA, Transaction::STATUS_CANCELADA, Transaction::STATUS_VENCIDA])],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'search.max' => 'La búsqueda no puede exceder los :max caracteres.',
            'type.in' => 'El tipo de transacción seleccionado no es válido.',
            'status.in' => 'El estado de transacción seleccionado no es válido.',
            'date_from.date' => 'La fecha inicial no es una fecha válida.',
            'date_to.date' => 'La fecha final no es una fecha válida.',
            'date_to.after_or_equal' => 'La fecha final no puede ser anterior a la fecha inicial.',
        ];
    }
}
