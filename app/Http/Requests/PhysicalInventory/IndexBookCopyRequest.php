<?php

declare(strict_types=1);

namespace App\Http\Requests\PhysicalInventory;

use App\Models\BookCopy;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndexBookCopyRequest extends FormRequest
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
            'search' => ['nullable', 'string', 'max:255'],
            'operational_status' => [
                'nullable',
                'string',
                Rule::in([BookCopy::STATUS_ACTIVO, BookCopy::STATUS_PERDIDO, BookCopy::STATUS_DE_BAJA]),
            ],
            'is_restricted' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'search.max' => 'La búsqueda no puede exceder los :max caracteres.',
            'operational_status.in' => 'El estado operativo seleccionado no es válido.',
            'is_restricted.boolean' => 'El filtro de restricción no es válido.',
        ];
    }
}
