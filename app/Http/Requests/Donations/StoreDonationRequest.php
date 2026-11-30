<?php

declare(strict_types=1);

namespace App\Http\Requests\Donations;

use App\Models\Donation;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDonationRequest extends FormRequest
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
            'donor_id' => [
                'required',
                'integer',
                Rule::exists('donors', 'id')->whereNull('deleted_at'),
            ],
            'donation_type' => ['required', 'string', Rule::in(array_keys(Donation::types()))],
            'received_at' => ['required', 'date'],
            'description' => ['required', 'string', 'max:5000'],
            'observations' => ['nullable', 'string', 'max:2000'],
            'amount' => ['nullable', 'required_if:donation_type,'.Donation::TYPE_MONETARIA, 'numeric', 'gt:0', 'decimal:0,2'],
            'currency' => [
                'nullable',
                'required_if:donation_type,'.Donation::TYPE_MONETARIA,
                'string',
                Rule::in(array_keys(Donation::currencies())),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'donor_id.required' => 'El donante es obligatorio.',
            'donor_id.exists' => 'El donante seleccionado no existe o fue dado de baja.',
            'donation_type.required' => 'El tipo de donación es obligatorio.',
            'donation_type.in' => 'El tipo de donación seleccionado no es válido.',
            'received_at.required' => 'La fecha de recepción es obligatoria.',
            'received_at.date' => 'La fecha de recepción no es válida.',
            'description.required' => 'La descripción de lo recibido es obligatoria.',
            'description.max' => 'La descripción no puede exceder los :max caracteres.',
            'observations.max' => 'Las observaciones no pueden exceder los :max caracteres.',
            'amount.required_if' => 'Las donaciones monetarias exigen un importe.',
            'amount.numeric' => 'El importe debe ser un número.',
            'amount.gt' => 'El importe debe ser mayor que cero.',
            'amount.decimal' => 'El importe admite como máximo dos decimales.',
            'currency.required_if' => 'Las donaciones monetarias exigen una moneda.',
            'currency.in' => 'La moneda seleccionada no es válida.',
        ];
    }
}
