<?php

declare(strict_types=1);

namespace App\Http\Requests\Catalog;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBookCollectionRequest extends FormRequest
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
            'name' => [
                'required',
                'string',
                'max:120',
                Rule::unique('book_collections', 'name')->ignore($this->route('book_collection'))->withoutTrashed(),
            ],
            'description' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'El nombre de la colección es obligatorio.',
            'name.max' => 'El nombre no puede exceder los :max caracteres.',
            'name.unique' => 'Ya existe una colección registrada con este nombre.',
            'description.max' => 'La descripción no puede exceder los :max caracteres.',
        ];
    }
}
