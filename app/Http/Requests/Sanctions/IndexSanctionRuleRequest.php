<?php

declare(strict_types=1);

namespace App\Http\Requests\Sanctions;

use App\Models\SanctionRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndexSanctionRuleRequest extends FormRequest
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
            'gravedad' => ['nullable', 'string', Rule::in(array_keys(SanctionRule::SEVERITIES))],
            'tipo_medida' => ['nullable', 'string', Rule::in(array_keys(SanctionRule::MEASURES))],
            'estado' => ['nullable', 'string', Rule::in(['activa', 'inactiva'])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'gravedad.in' => 'La gravedad seleccionada no es válida.',
            'tipo_medida.in' => 'La medida seleccionada no es válida.',
            'estado.in' => 'El estado seleccionado no es válido.',
        ];
    }

    /**
     * @return array{gravedad: string, measure: string, state: string}
     */
    public function filters(): array
    {
        $data = $this->validated();

        return [
            'gravedad' => (string) ($data['gravedad'] ?? ''),
            'tipo_medida' => (string) ($data['measure'] ?? ''),
            'estado' => (string) ($data['state'] ?? ''),
        ];
    }
}
