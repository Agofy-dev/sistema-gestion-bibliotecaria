<?php

declare(strict_types=1);

namespace App\Http\Requests\Donations;

use App\Models\Donation;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DecideDonationRequest extends FormRequest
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
                Rule::in([Donation::STATUS_ACEPTADA, Donation::STATUS_RECHAZADA]),
            ],
            'observaciones_decision' => [
                'nullable',
                'string',
                'max:2000',
                'required_if:decision,'.Donation::STATUS_RECHAZADA,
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
