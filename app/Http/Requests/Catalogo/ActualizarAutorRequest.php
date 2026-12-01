<?php

declare(strict_types=1);

namespace App\Http\Requests\Catalogo;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ActualizarAutorRequest extends FormRequest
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
            'nombre' => [
                'required',
                'string',
                'max:150',
                Rule::unique('autores', 'nombre')->ignore($this->route('autor'))->withoutTrashed(),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nombre.required' => 'El nombre del autor es obligatorio.',
            'nombre.max' => 'El nombre no puede exceder los :max caracteres.',
            'nombre.unique' => 'Ya existe un autor registrado con este nombre.',
        ];
    }
}
