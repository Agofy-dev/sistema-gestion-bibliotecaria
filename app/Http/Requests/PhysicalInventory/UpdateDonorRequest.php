<?php

declare(strict_types=1);

namespace App\Http\Requests\PhysicalInventory;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateDonorRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * La autorización real la aplican el middleware 'admin' de la ruta y
     * el middleware del controlador; aquí se permite el paso para validar.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'status' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * Get the custom validation messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'El nombre del donante es obligatorio.',
            'name.max' => 'El nombre no puede exceder los :max caracteres.',
            'status.boolean' => 'El estado seleccionado no es válido.',
        ];
    }
}
