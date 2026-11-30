<?php

declare(strict_types=1);

namespace App\Http\Requests\Sanctions;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSanctionRequest extends FormRequest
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
            'incident_id' => [
                'required',
                'integer',
                Rule::exists('incidents', 'id'),
            ],
            'sanction_rule_id' => [
                'required',
                'integer',
                Rule::exists('sanction_rules', 'id'),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'incident_id.required' => 'La sanción debe estar asociada a una incidencia.',
            'incident_id.exists' => 'La incidencia seleccionada no existe.',
            'sanction_rule_id.required' => 'Debe seleccionar la regla aplicable.',
            'sanction_rule_id.exists' => 'La regla seleccionada no existe.',
        ];
    }
}
