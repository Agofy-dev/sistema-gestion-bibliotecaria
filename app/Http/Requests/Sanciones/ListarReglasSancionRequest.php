<?php

declare(strict_types=1);

namespace App\Http\Requests\Sanciones;

use App\Models\ReglaSancion;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListarReglasSancionRequest extends FormRequest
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
            'gravedad' => ['nullable', 'string', Rule::in(array_keys(ReglaSancion::GRAVEDADES))],
            'tipo_medida' => ['nullable', 'string', Rule::in(array_keys(ReglaSancion::MEDIDAS))],
            'estado' => ['nullable', 'string', Rule::in(['activa', 'inactiva'])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'gravedad.in' => 'La gravedad seleccionada no es válida.',
            'tipo_medida.in' => 'La medida seleccionada no es válida.',
            'estado.in' => 'El estado seleccionado no es válido.',
        ];
    }

    /**
     * @return array{gravedad: string, tipo_medida: string, estado: string}
     */
    public function filtros(): array
    {
        $datos = $this->validated();

        return [
            'gravedad' => (string) ($datos['gravedad'] ?? ''),
            'tipo_medida' => (string) ($datos['tipo_medida'] ?? ''),
            'estado' => (string) ($datos['estado'] ?? ''),
        ];
    }
}
