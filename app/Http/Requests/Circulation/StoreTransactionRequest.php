<?php

declare(strict_types=1);

namespace App\Http\Requests\Circulation;

use App\Models\BookCopy;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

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
            'type' => ['required', 'string', Rule::in([Transaction::TYPE_PRESTAMO, Transaction::TYPE_RESERVA, Transaction::TYPE_DONACION])],
            'user_id' => ['required', 'integer', Rule::exists('users', 'id')->whereNull('deleted_at')],
            'transaction_date' => ['required', 'date'],
            'due_date' => ['nullable', 'date', 'after_or_equal:transaction_date'],
            'reading_desk' => ['nullable', 'string', 'max:50', 'required_if:type,prestamo'],
            'donor_id' => ['nullable', 'integer', 'required_if:type,donacion', Rule::exists('donors', 'id')->whereNull('deleted_at')],
            'details' => ['required', 'array', 'min:1'],
            'details.*.book_copy_id' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('book_copies', 'id')->where(function ($query) {
                    $query->where('operational_status', BookCopy::STATUS_ACTIVO)
                        ->whereNull('deleted_at')
                        ->whereNotExists(function ($subquery): void {
                            $subquery->select(DB::raw(1))
                                ->from('transaction_details')
                                ->join('transactions', 'transactions.id', '=', 'transaction_details.transaction_id')
                                ->whereColumn('transaction_details.book_copy_id', 'book_copies.id')
                                ->where('transaction_details.status', TransactionDetail::STATUS_PRESTADO)
                                ->whereIn('transactions.status', [Transaction::STATUS_ACTIVA, Transaction::STATUS_VENCIDA]);
                        });
                }),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'type.required' => 'El tipo de transacción es obligatorio.',
            'type.in' => 'El tipo de transacción seleccionado no es válido.',
            'user_id.required' => 'El usuario es obligatorio.',
            'user_id.exists' => 'El usuario seleccionado no existe o está inactivo.',
            'transaction_date.required' => 'La fecha de transacción es obligatoria.',
            'transaction_date.date' => 'La fecha de transacción no es una fecha válida.',
            'due_date.date' => 'La fecha de vencimiento no es una fecha válida.',
            'due_date.after_or_equal' => 'La fecha de vencimiento no puede ser anterior a la fecha de transacción.',
            'reading_desk.required_if' => 'La mesa de lectura es obligatoria para préstamos.',
            'reading_desk.max' => 'La mesa de lectura no puede exceder los :max caracteres.',
            'donor_id.required_if' => 'El donante es obligatorio para donaciones.',
            'donor_id.exists' => 'El donante seleccionado no existe o está inactivo.',
            'details.required' => 'Debe seleccionar al menos un ejemplar.',
            'details.min' => 'Debe seleccionar al menos un ejemplar.',
            'details.*.book_copy_id.required' => 'El ejemplar es obligatorio.',
            'details.*.book_copy_id.distinct' => 'No puede seleccionar el mismo ejemplar más de una vez.',
            'details.*.book_copy_id.exists' => 'Uno de los ejemplares seleccionados no existe o no está disponible.',
        ];
    }
}
