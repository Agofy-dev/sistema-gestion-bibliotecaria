<?php

declare(strict_types=1);

namespace App\Http\Requests\Circulation;

use App\Models\Fine;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndexFineRequest extends FormRequest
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
            'tipo' => ['nullable', 'string', Rule::in(Fine::TYPES)],
            'status' => ['nullable', 'string', Rule::in(Fine::STATUSES)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'search.max' => 'La búsqueda no puede exceder los :max caracteres.',
            'tipo.in' => 'El tipo de sanción seleccionado no es válido.',
            'status.in' => 'El estado de sanción seleccionado no es válido.',
        ];
    }
}
