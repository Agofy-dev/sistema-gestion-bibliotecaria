<?php

declare(strict_types=1);

namespace App\Http\Requests\Circulacion;

use App\Models\Lectura;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Pausa de una lectura propia (Frente 5B/5C).
 *
 * El motivo es obligatorio: «Continuaré mañana» reserva el ejemplar; los otros
 * dos motivos dejan la devolución pendiente de la inspección del Bibliotecario.
 */
class PausarLecturaRequest extends FormRequest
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
            'motivo_pausa' => ['required', 'string', Rule::in(array_keys(Lectura::MOTIVOS))],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'motivo_pausa.required' => 'Seleccione el motivo de la pausa.',
            'motivo_pausa.in' => 'El motivo debe ser «Continuaré mañana», «No quiero seguir leyéndolo» o «Lo terminé».',
        ];
    }
}
