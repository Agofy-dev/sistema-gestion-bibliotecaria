<?php

declare(strict_types=1);

namespace App\Http\Requests\Circulacion;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Solicitud de lectura en sala desde la ficha del catálogo (Frente 4).
 *
 * El libro llega por la ruta; el formulario solo elige el ejemplar físico.
 * Las reglas de disponibilidad, restricción y cupo viven en el servicio.
 */
class GuardarSolicitudLecturaRequest extends FormRequest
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
            'ejemplar_id.required' => 'Debe seleccionar un ejemplar para solicitar la lectura.',
            'ejemplar_id.integer' => 'El ejemplar seleccionado no es válido.',
            'ejemplar_id.exists' => 'El ejemplar seleccionado no existe o fue dado de baja.',
        ];
    }
}
