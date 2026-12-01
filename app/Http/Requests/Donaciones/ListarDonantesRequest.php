<?php

declare(strict_types=1);

namespace App\Http\Requests\Donaciones;

use App\Models\Donante;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListarDonantesRequest extends FormRequest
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
            'tipo_donante' => ['nullable', 'string', Rule::in(array_keys(Donante::tipos()))],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'search.max' => 'La búsqueda no puede exceder los :max caracteres.',
            'tipo_donante.in' => 'El tipo de donante seleccionado no es válido.',
        ];
    }
}
