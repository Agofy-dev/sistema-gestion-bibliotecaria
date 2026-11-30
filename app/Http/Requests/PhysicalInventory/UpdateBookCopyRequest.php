<?php

declare(strict_types=1);

namespace App\Http\Requests\PhysicalInventory;

use App\Models\BookCopy;
use App\Models\Donation;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBookCopyRequest extends FormRequest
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
            'book_id' => ['required', 'integer', Rule::exists('books', 'id')->whereNull('deleted_at')],
            'donation_id' => [
                'nullable',
                'integer',
                Rule::exists('donations', 'id')
                    ->where('donation_type', Donation::TYPE_BIBLIOGRAFICA)
                    ->where('status', Donation::STATUS_ACEPTADA),
            ],
            'is_restricted' => ['sometimes', 'boolean'],
            'operational_status' => [
                'required',
                'string',
                Rule::in([BookCopy::STATUS_ACTIVO, BookCopy::STATUS_PERDIDO, BookCopy::STATUS_DE_BAJA]),
            ],
            'barcode' => [
                'required',
                'string',
                'max:255',
                Rule::unique('book_copies', 'barcode')->ignore($this->route('book_copy'))->withoutTrashed(),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'book_id.required' => 'El libro es obligatorio.',
            'book_id.exists' => 'El libro seleccionado no existe o está inactivo.',
            'donation_id.integer' => 'La donación seleccionada no es válida.',
            'donation_id.exists' => 'Solo se puede vincular una donación bibliográfica en estado aceptada.',
            'is_restricted.boolean' => 'La restricción del ejemplar no es válida.',
            'operational_status.required' => 'El estado operativo es obligatorio.',
            'operational_status.in' => 'El estado operativo seleccionado no es válido.',
            'barcode.required' => 'El código de barras es obligatorio.',
            'barcode.max' => 'El código de barras no puede exceder los :max caracteres.',
            'barcode.unique' => 'Ya existe un ejemplar registrado con este código de barras.',
        ];
    }
}
