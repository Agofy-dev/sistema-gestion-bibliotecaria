<?php

declare(strict_types=1);

namespace App\Http\Requests\Sanctions;

use App\Models\Sanction;
use App\Models\SanctionRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndexSanctionRequest extends FormRequest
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
            'estado' => ['nullable', 'string', Rule::in(array_keys(Sanction::STATUSES))],
            'medida' => ['nullable', 'string', Rule::in(array_keys(SanctionRule::MEASURES))],
            'reader' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'estado.in' => 'El estado de la sanción seleccionado no es válido.',
            'medida.in' => 'La medida seleccionada no es válida.',
            'reader.max' => 'La búsqueda de lector no puede exceder los :max caracteres.',
        ];
    }

    /**
     * @return array{status: string, measure: string, reader: string}
     */
    public function filters(): array
    {
        $data = $this->validated();

        return [
            'estado' => (string) ($data['status'] ?? ''),
            'medida' => (string) ($data['measure'] ?? ''),
            'reader' => (string) ($data['reader'] ?? ''),
        ];
    }
}
