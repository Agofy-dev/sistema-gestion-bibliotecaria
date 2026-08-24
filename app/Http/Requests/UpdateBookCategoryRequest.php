<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBookCategoryRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:255'],
            'code' => [
                'required',
                'string',
                'max:255',
                Rule::unique('book_categories')
                    ->ignore($this->route('book_category'))
                    ->withoutTrashed(),
            ],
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
            'name.required' => 'El nombre de la categoría es obligatorio.',
            'name.max' => 'El nombre no puede exceder los :max caracteres.',
            'code.required' => 'El código de la categoría es obligatorio.',
            'code.unique' => 'Ya existe una categoría registrada con este código.',
            'status.boolean' => 'El estado seleccionado no es válido.',
        ];
    }
}
