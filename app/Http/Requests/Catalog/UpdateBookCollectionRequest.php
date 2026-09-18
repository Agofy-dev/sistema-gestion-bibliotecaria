<?php

declare(strict_types=1);

namespace App\Http\Requests\Catalog;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBookCollectionRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * La autorización real la aplican el middleware 'admin' de la ruta y
     * el middleware del controlador; aquí se permite el paso para validar.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('book_collections', 'name')->ignore($this->route('book_collection'))->withoutTrashed()],
            'code' => ['required', 'string', 'max:255', Rule::unique('book_collections', 'code')->ignore($this->route('book_collection'))->withoutTrashed()],
            'status' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * Get the custom validation messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'El nombre de la colección es obligatorio.',
            'name.max' => 'El nombre no puede exceder los :max caracteres.',
            'name.unique' => 'Ya existe una colección registrada con este nombre.',
            'code.required' => 'El código de la colección es obligatorio.',
            'code.max' => 'El código no puede exceder los :max caracteres.',
            'code.unique' => 'Ya existe una colección registrada con este código.',
            'status.boolean' => 'El estado seleccionado no es válido.',
        ];
    }
}
