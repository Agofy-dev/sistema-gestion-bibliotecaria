<?php

declare(strict_types=1);

namespace App\Http\Requests\Sanciones;

use App\Models\ReglaSancion;
use App\Models\Sancion;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListarSancionesRequest extends FormRequest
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
            'estado' => ['nullable', 'string', Rule::in(array_keys(Sancion::ESTADOS))],
            'medida' => ['nullable', 'string', Rule::in(array_keys(ReglaSancion::MEDIDAS))],
            'lector' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'estado.in' => 'El estado de la sanción seleccionado no es válido.',
            'medida.in' => 'La medida seleccionada no es válida.',
            'lector.max' => 'La búsqueda de lector no puede exceder los :max caracteres.',
        ];
    }

    /**
     * @return array{estado: string, medida: string, lector: string}
     */
    public function filtros(): array
    {
        $datos = $this->validated();

        return [
            'estado' => (string) ($datos['estado'] ?? ''),
            'medida' => (string) ($datos['medida'] ?? ''),
            'lector' => (string) ($datos['lector'] ?? ''),
        ];
    }
}
