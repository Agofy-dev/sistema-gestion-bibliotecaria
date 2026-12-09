<?php

declare(strict_types=1);

namespace App\Http\Requests\Circulacion;

use App\Models\SolicitudLectura;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Filtros del listado de solicitudes de lectura en sala (Frente 4).
 */
class ListarSolicitudesRequest extends FormRequest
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
            'estado' => ['nullable', 'string', Rule::in(array_keys(SolicitudLectura::estados()))],
            'lector' => ['nullable', 'string', 'max:255'],
            'libro' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'estado.in' => 'El estado de la solicitud seleccionado no es válido.',
            'lector.max' => 'La búsqueda de lector no puede exceder los :max caracteres.',
            'libro.max' => 'La búsqueda de libro no puede exceder los :max caracteres.',
        ];
    }
}
