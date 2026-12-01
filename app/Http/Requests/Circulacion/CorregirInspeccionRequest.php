<?php

declare(strict_types=1);

namespace App\Http\Requests\Circulacion;

use App\Models\Inspeccion;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CorregirInspeccionRequest extends FormRequest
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
            'resultado' => ['required', 'string', Rule::in(array_keys(Inspeccion::RESULTADOS))],
            'observaciones' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'resultado.required' => 'Debe registrar el resultado corregido de la inspección.',
            'resultado.in' => 'El resultado debe ser «Buenas condiciones» o «Con daños».',
            'observaciones.max' => 'Las observaciones no pueden exceder los :max caracteres.',
        ];
    }
}
