<?php

declare(strict_types=1);

namespace App\Http\Requests\Fines;

use App\Models\Fine;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateFineRequest extends FormRequest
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
            'user_id' => ['sometimes', 'required', 'integer', Rule::exists('users', 'id')->whereNull('deleted_at')],
            'transaction_id' => ['nullable', 'integer', Rule::exists('transactions', 'id')->whereNull('deleted_at')],
            'transaction_detail_id' => ['nullable', 'integer', Rule::exists('transaction_details', 'id')->whereNull('deleted_at')],
            'book_copy_id' => ['nullable', 'integer', Rule::exists('book_copies', 'id')->whereNull('deleted_at')],
            'tipo' => ['sometimes', 'required', 'string', Rule::in(Fine::TYPES)],
            'monto' => ['nullable', 'numeric', 'min:0', 'decimal:0,2', Rule::requiredIf(fn () => $this->input('tipo') === Fine::TYPE_MONETARY)],
            'motivo' => ['sometimes', 'required', 'string', 'max:1000'],
            'dias_suspension' => ['nullable', 'integer', 'min:1', 'max:3650', Rule::requiredIf(fn () => $this->input('tipo') === Fine::TYPE_TEMPORARY_SUSPENSION)],
            'suspension_hasta' => ['nullable', 'date', 'after_or_equal:today'],
            'status' => ['sometimes', 'required', 'string', Rule::in(Fine::STATUSES)],
            'fecha_pago' => ['nullable', 'date', Rule::requiredIf(fn () => $this->input('status') === Fine::STATUS_PAID)],
            'created_by' => ['nullable', 'integer', Rule::exists('users', 'id')->whereNull('deleted_at')],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'user_id.required' => 'El usuario es obligatorio.',
            'user_id.exists' => 'El usuario seleccionado no existe o está inactivo.',
            'tipo.required' => 'El tipo de sanción es obligatorio.',
            'tipo.in' => 'El tipo de sanción seleccionado no es válido.',
            'monto.required' => 'El monto es obligatorio para sanciones monetarias.',
            'motivo.required' => 'El motivo es obligatorio.',
            'motivo.max' => 'El motivo no puede exceder los :max caracteres.',
            'dias_suspension.required' => 'Los días de suspensión son obligatorios para suspensión temporal.',
            'status.required' => 'El estado es obligatorio.',
            'status.in' => 'El estado seleccionado no es válido.',
            'fecha_pago.required' => 'La fecha de pago es obligatoria cuando el estado es pagada.',
        ];
    }
}
