<?php

declare(strict_types=1);

namespace App\Http\Requests\Sanciones;

use App\Models\Incidencia;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListarIncidenciasRequest extends FormRequest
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
            'estado' => ['nullable', 'string', Rule::in(array_keys(Incidencia::ESTADOS))],
            'lector' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'estado.in' => 'El estado de la incidencia seleccionado no es válido.',
            'lector.max' => 'La búsqueda de lector no puede exceder los :max caracteres.',
        ];
    }

    /**
     * @return array{estado: string, lector: string}
     */
    public function filtros(): array
    {
        $datos = $this->validated();

        return [
            'estado' => (string) ($datos['estado'] ?? ''),
            'lector' => (string) ($datos['lector'] ?? ''),
        ];
    }
}
