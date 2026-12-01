<?php

declare(strict_types=1);

namespace App\Http\Requests\Sanctions;

use App\Models\Sanction;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CloseSanctionRequest extends FormRequest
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
            'outcome' => [
                'required',
                'string',
                Rule::in([Sanction::STATUS_LEVANTADA, Sanction::STATUS_CUMPLIDA]),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'outcome.required' => 'Debe indicar el resultado del cierre.',
            'outcome.in' => 'El cierre debe ser LEVANTADA o CUMPLIDA.',
        ];
    }
}
