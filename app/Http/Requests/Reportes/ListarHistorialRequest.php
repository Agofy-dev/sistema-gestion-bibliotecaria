<?php

declare(strict_types=1);

namespace App\Http\Requests\Reportes;

use App\Services\Historial\ServicioHistorial;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * F6-T3 · Filtros de consulta histórica (CU-19).
 */
class ListarHistorialRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'categoria' => ['nullable', 'string', Rule::in(array_keys(ServicioHistorial::CATEGORIAS))],
            'desde' => ['nullable', 'date'],
            'hasta' => ['nullable', 'date', 'after_or_equal:desde'],
            'usuario' => ['nullable', 'integer', Rule::exists('usuarios', 'id')],
            'evento' => ['nullable', 'string', 'max:100'],
            'entidad' => ['nullable', 'string', 'max:150'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'categoria.in' => 'La categoría histórica seleccionada no es válida.',
            'desde.date' => 'La fecha inicial no es válida.',
            'hasta.date' => 'La fecha final no es válida.',
            'hasta.after_or_equal' => 'La fecha final no puede ser anterior a la fecha inicial.',
            'usuario.exists' => 'El usuario seleccionado no existe.',
            'evento.max' => 'El tipo de evento no puede exceder los :max caracteres.',
            'entidad.max' => 'La entidad no puede exceder los :max caracteres.',
        ];
    }
}
