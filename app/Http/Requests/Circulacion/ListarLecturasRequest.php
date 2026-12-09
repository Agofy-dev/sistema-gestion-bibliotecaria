<?php

declare(strict_types=1);

namespace App\Http\Requests\Circulacion;

use App\Models\Lectura;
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
     * Normaliza los estados heredados en minúsculas a las claves derivadas.
     */
    protected function prepareForValidation(): void
    {
        if ($this->filled('estado')) {
            $this->merge([
                'estado' => mb_strtoupper((string) $this->input('estado')),
            ]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:255'],
            'estado' => ['nullable', 'string', Rule::in(array_keys(Lectura::estados()))],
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
