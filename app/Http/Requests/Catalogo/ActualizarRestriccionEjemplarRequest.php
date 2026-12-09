<?php

declare(strict_types=1);

namespace App\Http\Requests\Catalogo;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ActualizarRestriccionEjemplarRequest extends FormRequest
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
            'es_restringido' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'es_restringido.required' => 'Debe indicar si el ejemplar queda restringido.',
            'es_restringido.boolean' => 'La restricción del ejemplar no es válida.',
        ];
    }
}
