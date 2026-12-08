<?php

declare(strict_types=1);

namespace App\Http\Requests\Catalogo;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ActualizarColeccionLibroRequest extends FormRequest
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
                'max:120',
                Rule::unique('colecciones_libro', 'nombre')->ignore($this->route('coleccion'))->withoutTrashed(),
            ],
            'descripcion' => ['nullable', 'string', 'max:255'],
            'tipo' => ['nullable', 'string', 'max:60'],
            'editorial' => ['nullable', 'string', 'max:150'],
            'anio' => ['nullable', 'integer', 'min:1', 'max:2100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nombre.required' => 'El nombre de la colección es obligatorio.',
            'nombre.max' => 'El nombre no puede exceder los :max caracteres.',
            'nombre.unique' => 'Ya existe una colección registrada con este nombre.',
            'descripcion.max' => 'La descripción no puede exceder los :max caracteres.',
            'tipo.max' => 'El tipo de colección no puede exceder los :max caracteres.',
            'editorial.max' => 'La editorial no puede exceder los :max caracteres.',
            'anio.integer' => 'El año debe ser un número entero.',
            'anio.min' => 'El año debe ser mayor o igual a :min.',
            'anio.max' => 'El año debe ser menor o igual a :max.',
        ];
    }
}
