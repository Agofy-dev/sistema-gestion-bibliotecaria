<?php

declare(strict_types=1);

namespace App\Http\Requests\Donaciones;

use App\Models\Donante;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ActualizarDonanteRequest extends FormRequest
{
    /**
     * La autorización la aplican el middleware de ruta y el controlador.
     */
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
            'tipo_donante' => ['required', 'string', Rule::in(array_keys(Donante::tipos()))],
            'nombre' => ['required', 'string', 'max:200'],
            'telefono' => ['nullable', 'string', 'max:30'],
            'correo' => ['nullable', 'email', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'tipo_donante.required' => 'El tipo de donante es obligatorio.',
            'tipo_donante.in' => 'El tipo de donante seleccionado no es válido.',
            'nombre.required' => 'El nombre del donante es obligatorio.',
            'nombre.max' => 'El nombre no puede exceder los :max caracteres.',
            'telefono.max' => 'El teléfono no puede exceder los :max caracteres.',
            'correo.email' => 'El correo electrónico no tiene un formato válido.',
            'correo.max' => 'El correo electrónico no puede exceder los :max caracteres.',
        ];
    }
}
