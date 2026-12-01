<?php

declare(strict_types=1);

namespace App\Http\Requests\Circulacion;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GuardarLecturaRequest extends FormRequest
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
            'lector_id' => [
                'required',
                'integer',
                Rule::exists('usuarios', 'id')->whereNull('deleted_at'),
            ],
            'ejemplar_id' => [
                'required',
                'integer',
                Rule::exists('ejemplares', 'id')->whereNull('deleted_at'),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'lector_id.required' => 'Debe seleccionar un lector.',
            'lector_id.exists' => 'El lector seleccionado no existe o fue dado de baja.',
            'ejemplar_id.required' => 'Debe seleccionar un ejemplar.',
            'ejemplar_id.exists' => 'El ejemplar seleccionado no existe o fue dado de baja.',
        ];
    }
}
