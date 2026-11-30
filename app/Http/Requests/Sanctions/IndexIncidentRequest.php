<?php

declare(strict_types=1);

namespace App\Http\Requests\Sanctions;

use App\Models\Incident;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndexIncidentRequest extends FormRequest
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
            'status' => ['nullable', 'string', Rule::in(array_keys(Incident::STATUSES))],
            'reader' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status.in' => 'El estado de la incidencia seleccionado no es válido.',
            'reader.max' => 'La búsqueda de lector no puede exceder los :max caracteres.',
        ];
    }

    /**
     * @return array{status: string, reader: string}
     */
    public function filters(): array
    {
        $data = $this->validated();

        return [
            'status' => (string) ($data['status'] ?? ''),
            'reader' => (string) ($data['reader'] ?? ''),
        ];
    }
}
