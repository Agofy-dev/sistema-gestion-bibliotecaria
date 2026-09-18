<?php

declare(strict_types=1);

namespace App\Http\Requests\PhysicalInventory;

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
            'book_case_id' => ['required', 'integer', Rule::exists('book_cases', 'id')->whereNull('deleted_at')],
            'cota' => ['required', 'string', 'max:255'],
            'barcode' => ['required', 'string', 'max:255', Rule::unique('book_copies', 'barcode')->ignore($this->route('book_copy'))->withoutTrashed()],
            'shelf_level' => ['required', 'string', 'max:255'],
            'condition' => ['required', 'string', Rule::in(['nuevo', 'bueno', 'regular', 'deteriorado'])],
            'status' => ['sometimes', 'boolean'],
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
            'book_case_id.required' => 'El estante es obligatorio.',
            'book_case_id.exists' => 'El estante seleccionado no existe o está inactivo.',
            'cota.required' => 'La cota es obligatoria.',
            'cota.max' => 'La cota no puede exceder los :max caracteres.',
            'barcode.required' => 'El código de barras es obligatorio.',
            'barcode.unique' => 'Ya existe un ejemplar registrado con este código de barras.',
            'shelf_level.required' => 'El nivel de estante es obligatorio.',
            'condition.required' => 'La condición del ejemplar es obligatoria.',
            'condition.in' => 'La condición seleccionada no es válida.',
            'status.boolean' => 'El estado seleccionado no es válido.',
        ];
    }
}
