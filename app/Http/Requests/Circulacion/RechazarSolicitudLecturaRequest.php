<?php

declare(strict_types=1);

namespace App\Http\Requests\Circulacion;

use App\Services\ServicioSolicitudesLectura;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Rechazo de una solicitud de lectura en sala con motivo obligatorio (Frente 4).
 *
 * El mínimo coincide con `ServicioSolicitudesLectura::MOTIVO_MINIMO`; el
 * servicio vuelve a validarlo porque también lo invoca la sanción automática.
 */
class RechazarSolicitudLecturaRequest extends FormRequest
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
            'motivo_rechazo' => [
                'required',
                'string',
                'min:'.ServicioSolicitudesLectura::MOTIVO_MINIMO,
                'max:1000',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'motivo_rechazo.required' => 'Debe indicar el motivo del rechazo.',
            'motivo_rechazo.min' => 'El motivo del rechazo debe tener al menos :min caracteres.',
            'motivo_rechazo.max' => 'El motivo del rechazo no puede exceder los :max caracteres.',
        ];
    }
}
