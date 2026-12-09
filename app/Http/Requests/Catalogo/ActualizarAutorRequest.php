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
                Rule::unique('autores', 'nombre')
                    ->where(fn ($query) => $query->where('apellido', $this->input('apellido')))
                    ->ignore($this->route('autor'))
                    ->withoutTrashed(),
            ],
            'apellido' => ['nullable', 'string', 'max:150'],
            'fecha_nacimiento' => ['nullable', 'date', 'before_or_equal:today'],
            'nacionalidad' => ['nullable', 'string', 'max:100'],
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
            'nombre.unique' => 'Ya existe un autor registrado con este nombre y apellido.',
            'apellido.max' => 'El apellido no puede exceder los :max caracteres.',
            'fecha_nacimiento.date' => 'La fecha de nacimiento debe ser una fecha válida.',
            'fecha_nacimiento.before_or_equal' => 'La fecha de nacimiento no puede ser posterior a hoy.',
            'nacionalidad.max' => 'La nacionalidad no puede exceder los :max caracteres.',
        ];
    }
}
