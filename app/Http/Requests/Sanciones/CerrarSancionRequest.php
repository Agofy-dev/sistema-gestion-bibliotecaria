<?php

declare(strict_types=1);

namespace App\Http\Requests\Sanciones;

use App\Models\Sancion;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CerrarSancionRequest extends FormRequest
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
            'resultado' => [
                'required',
                'string',
                Rule::in([Sancion::ESTADO_LEVANTADA, Sancion::ESTADO_CUMPLIDA]),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'resultado.required' => 'Debe indicar el resultado del cierre.',
            'resultado.in' => 'El cierre debe ser LEVANTADA o CUMPLIDA.',
        ];
    }
}
