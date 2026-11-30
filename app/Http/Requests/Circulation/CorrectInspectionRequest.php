<?php

declare(strict_types=1);

namespace App\Http\Requests\Circulation;

use App\Models\Inspection;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CorrectInspectionRequest extends FormRequest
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
            'result' => ['required', 'string', Rule::in(array_keys(Inspection::RESULTS))],
            'observations' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'result.required' => 'Debe registrar el resultado corregido de la inspección.',
            'result.in' => 'El resultado debe ser «Buenas condiciones» o «Con daños».',
            'observations.max' => 'Las observaciones no pueden exceder los :max caracteres.',
        ];
    }
}
