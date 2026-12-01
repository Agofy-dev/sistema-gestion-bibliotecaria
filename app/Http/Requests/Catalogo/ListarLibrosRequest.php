<?php

declare(strict_types=1);

namespace App\Http\Requests\Catalogo;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListarLibrosRequest extends FormRequest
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
            'autor_id' => ['nullable', 'integer', Rule::exists('autores', 'id')->whereNull('deleted_at')],
            'categoria_libro_id' => ['nullable', 'integer', Rule::exists('categorias_libro', 'id')->whereNull('deleted_at')],
            'coleccion_libro_id' => ['nullable', 'integer', Rule::exists('colecciones_libro', 'id')->whereNull('deleted_at')],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'search.max' => 'La búsqueda no puede exceder los :max caracteres.',
            'autor_id.exists' => 'El autor seleccionado no existe o está inactivo.',
            'categoria_libro_id.exists' => 'La categoría seleccionada no existe o está inactiva.',
            'coleccion_libro_id.exists' => 'La colección seleccionada no existe o está inactiva.',
        ];
    }
}
