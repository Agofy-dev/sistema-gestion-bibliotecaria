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
            'severity' => ['nullable', 'string', Rule::in(array_keys(SanctionRule::SEVERITIES))],
            'measure' => ['nullable', 'string', Rule::in(array_keys(SanctionRule::MEASURES))],
            'state' => ['nullable', 'string', Rule::in(['activa', 'inactiva'])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'severity.in' => 'La gravedad seleccionada no es válida.',
            'measure.in' => 'La medida seleccionada no es válida.',
            'state.in' => 'El estado seleccionado no es válido.',
        ];
    }

    /**
     * @return array{severity: string, measure: string, state: string}
     */
    public function filters(): array
    {
        $data = $this->validated();

        return [
            'severity' => (string) ($data['severity'] ?? ''),
            'measure' => (string) ($data['measure'] ?? ''),
            'state' => (string) ($data['state'] ?? ''),
        ];
    }
}
