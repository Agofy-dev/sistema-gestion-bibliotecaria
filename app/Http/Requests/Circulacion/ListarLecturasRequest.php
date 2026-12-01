<?php

declare(strict_types=1);

namespace App\Http\Requests\Circulacion;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListarLecturasRequest extends FormRequest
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
            'estado' => ['nullable', 'string', Rule::in(['activa', 'finalizada'])],
            'lector' => ['nullable', 'string', 'max:255'],
            'obra' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'search.max' => 'La búsqueda no puede exceder los :max caracteres.',
            'estado.in' => 'El estado de la lectura seleccionado no es válido.',
            'lector.max' => 'La búsqueda de lector no puede exceder los :max caracteres.',
            'obra.max' => 'La búsqueda de obra no puede exceder los :max caracteres.',
        ];
    }
}
