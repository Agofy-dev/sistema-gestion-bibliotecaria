<?php

declare(strict_types=1);

namespace App\Http\Requests\Donaciones;

use App\Models\Donacion;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DecidirDonacionRequest extends FormRequest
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
            'decision' => [
                'required',
                'string',
                Rule::in([Donacion::ESTADO_ACEPTADA, Donacion::ESTADO_RECHAZADA]),
            ],
            'observaciones_decision' => [
                'nullable',
                'string',
                'max:2000',
                'required_if:decision,'.Donacion::ESTADO_RECHAZADA,
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'decision.required' => 'Debe seleccionar aceptar o rechazar la donación.',
            'decision.in' => 'La decisión seleccionada no es válida.',
            'observaciones_decision.required_if' => 'El rechazo exige una justificación.',
            'observaciones_decision.max' => 'La justificación no puede exceder los :max caracteres.',
        ];
    }
}
