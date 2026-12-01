<?php

declare(strict_types=1);

namespace App\Http\Requests\Donations;

use App\Models\Donation;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndexDonationRequest extends FormRequest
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
            'status' => ['nullable', 'string', Rule::in(array_keys(Donation::statuses()))],
            'donation_type' => ['nullable', 'string', Rule::in(array_keys(Donation::types()))],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'search.max' => 'La búsqueda no puede exceder los :max caracteres.',
            'status.in' => 'El estado seleccionado no es válido.',
            'donation_type.in' => 'El tipo de donación seleccionado no es válido.',
        ];
    }
}
