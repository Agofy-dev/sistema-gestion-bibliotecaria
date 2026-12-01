<?php

declare(strict_types=1);

namespace App\Http\Requests\Donaciones;

use App\Models\Donacion;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GuardarDonacionRequest extends FormRequest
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
            'donante_id' => [
                'required',
                'integer',
                Rule::exists('donantes', 'id')->whereNull('deleted_at'),
            ],
            'tipo_donacion' => ['required', 'string', Rule::in(array_keys(Donacion::tipos()))],
            'recibida_en' => ['required', 'date'],
            'descripcion' => ['required', 'string', 'max:5000'],
            'observaciones' => ['nullable', 'string', 'max:2000'],
            'monto' => ['nullable', 'required_if:tipo_donacion,'.Donacion::TIPO_MONETARIA, 'numeric', 'gt:0', 'decimal:0,2'],
            'moneda' => [
                'nullable',
                'required_if:tipo_donacion,'.Donacion::TIPO_MONETARIA,
                'string',
                Rule::in(array_keys(Donacion::monedas())),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'donante_id.required' => 'El donante es obligatorio.',
            'donante_id.exists' => 'El donante seleccionado no existe o fue dado de baja.',
            'tipo_donacion.required' => 'El tipo de donación es obligatorio.',
            'tipo_donacion.in' => 'El tipo de donación seleccionado no es válido.',
            'recibida_en.required' => 'La fecha de recepción es obligatoria.',
            'recibida_en.date' => 'La fecha de recepción no es válida.',
            'descripcion.required' => 'La descripción de lo recibido es obligatoria.',
            'descripcion.max' => 'La descripción no puede exceder los :max caracteres.',
            'observaciones.max' => 'Las observaciones no pueden exceder los :max caracteres.',
            'monto.required_if' => 'Las donaciones monetarias exigen un importe.',
            'monto.numeric' => 'El importe debe ser un número.',
            'monto.gt' => 'El importe debe ser mayor que cero.',
            'monto.decimal' => 'El importe admite como máximo dos decimales.',
            'moneda.required_if' => 'Las donaciones monetarias exigen una moneda.',
            'moneda.in' => 'La moneda seleccionada no es válida.',
        ];
    }
}
