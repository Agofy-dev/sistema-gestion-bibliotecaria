<?php

declare(strict_types=1);

namespace App\Http\Requests\Circulation;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreReadingRequest extends FormRequest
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
            'reader_user_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->whereNull('deleted_at'),
            ],
            'book_copy_id' => [
                'required',
                'integer',
                Rule::exists('book_copies', 'id')->whereNull('deleted_at'),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reader_user_id.required' => 'Debe seleccionar un lector.',
            'reader_user_id.exists' => 'El lector seleccionado no existe o fue dado de baja.',
            'book_copy_id.required' => 'Debe seleccionar un ejemplar.',
            'book_copy_id.exists' => 'El ejemplar seleccionado no existe o fue dado de baja.',
        ];
    }
}
