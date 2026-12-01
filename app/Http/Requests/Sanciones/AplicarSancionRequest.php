<?php

declare(strict_types=1);

namespace App\Http\Requests\Sanciones;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AplicarSancionRequest extends FormRequest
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
            'incidencia_id' => [
                'required',
                'integer',
                Rule::exists('incidencias', 'id'),
            ],
            'regla_sancion_id' => [
                'required',
                'integer',
                Rule::exists('reglas_sancion', 'id'),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'incidencia_id.required' => 'La sanción debe estar asociada a una incidencia.',
            'incidencia_id.exists' => 'La incidencia seleccionada no existe.',
            'regla_sancion_id.required' => 'Debe seleccionar la regla aplicable.',
            'regla_sancion_id.exists' => 'La regla seleccionada no existe.',
        ];
    }
}
