<?php

declare(strict_types=1);

namespace App\Http\Requests\Donaciones;

use App\Models\Donacion;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListarDonacionesRequest extends FormRequest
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
            'search' => ['nullable', 'string', 'max:255'],
            'estado' => ['nullable', 'string', Rule::in(array_keys(Donacion::estados()))],
            'tipo_donacion' => ['nullable', 'string', Rule::in(array_keys(Donacion::tipos()))],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'search.max' => 'La búsqueda no puede exceder los :max caracteres.',
            'estado.in' => 'El estado seleccionado no es válido.',
            'tipo_donacion.in' => 'El tipo de donación seleccionado no es válido.',
        ];
    }
}
