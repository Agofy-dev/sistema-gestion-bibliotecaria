<?php

declare(strict_types=1);

namespace App\Http\Requests\Circulation;

use App\Models\TransactionDetail;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReturnTransactionRequest extends FormRequest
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
        $transaction = $this->route('transaction');
        $transactionId = $transaction instanceof \App\Models\Transaction ? $transaction->id : $transaction;

        return [
            'items' => ['required', 'array', 'min:1'],
            'items.*.detail_id' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('transaction_details', 'id')->where(function ($query) use ($transactionId) {
                    $query->where('transaction_id', $transactionId)
                        ->whereNull('deleted_at')
                        ->where('status', TransactionDetail::STATUS_PRESTADO);
                }),
            ],
            'items.*.status' => [
                'required',
                'string',
                Rule::in([
                    TransactionDetail::STATUS_DEVUELTO,
                    TransactionDetail::STATUS_DANADO,
                    TransactionDetail::STATUS_PERDIDO,
                ]),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'items.required' => 'Debe seleccionar al menos un ejemplar para devolver.',
            'items.min' => 'Debe seleccionar al menos un ejemplar para devolver.',
            'items.*.detail_id.required' => 'El ejemplar es obligatorio.',
            'items.*.detail_id.distinct' => 'No puede procesar el mismo ejemplar más de una vez.',
            'items.*.detail_id.exists' => 'El ejemplar seleccionado no pertenece a esta transacción o ya fue procesado.',
            'items.*.status.required' => 'El estado de devolución es obligatorio.',
            'items.*.status.in' => 'El estado de devolución seleccionado no es válido.',
        ];
    }
}
