<?php

declare(strict_types=1);

namespace App\Http\Requests\PhysicalInventory;

use App\Models\Donor;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDonorRequest extends FormRequest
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
            'donor_type' => ['required', 'string', Rule::in(array_keys(Donor::types()))],
            'name' => ['required', 'string', 'max:200'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'donor_type.required' => 'El tipo de donante es obligatorio.',
            'donor_type.in' => 'El tipo de donante seleccionado no es válido.',
            'name.required' => 'El nombre del donante es obligatorio.',
            'name.max' => 'El nombre no puede exceder los :max caracteres.',
            'phone.max' => 'El teléfono no puede exceder los :max caracteres.',
            'email.email' => 'El correo electrónico no tiene un formato válido.',
            'email.max' => 'El correo electrónico no puede exceder los :max caracteres.',
        ];
    }
}
