<?php

declare(strict_types=1);

namespace App\Http\Requests\Catalog;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndexBookRequest extends FormRequest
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
            'author_id' => ['nullable', 'integer', Rule::exists('authors', 'id')->whereNull('deleted_at')],
            'category_id' => ['nullable', 'integer', Rule::exists('book_categories', 'id')->whereNull('deleted_at')],
            'collection_id' => ['nullable', 'integer', Rule::exists('book_collections', 'id')->whereNull('deleted_at')],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'search.max' => 'La búsqueda no puede exceder los :max caracteres.',
            'author_id.exists' => 'El autor seleccionado no existe o está inactivo.',
            'category_id.exists' => 'La categoría seleccionada no existe o está inactiva.',
            'collection_id.exists' => 'La colección seleccionada no existe o está inactiva.',
        ];
    }
}
