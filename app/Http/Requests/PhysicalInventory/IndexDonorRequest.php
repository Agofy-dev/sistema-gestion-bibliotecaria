<?php

declare(strict_types=1);

namespace App\Http\Requests\PhysicalInventory;

use App\Models\Donor;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndexDonorRequest extends FormRequest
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
            'donor_type' => ['nullable', 'string', Rule::in(array_keys(Donor::types()))],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'search.max' => 'La búsqueda no puede exceder los :max caracteres.',
            'donor_type.in' => 'El tipo de donante seleccionado no es válido.',
        ];
    }
}
