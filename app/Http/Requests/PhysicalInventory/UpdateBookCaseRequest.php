<?php

declare(strict_types=1);

namespace App\Http\Requests\PhysicalInventory;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBookCaseRequest extends FormRequest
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
            'location_id' => ['required', 'integer', Rule::exists('locations', 'id')->whereNull('deleted_at')],
            'name' => ['required', 'string', 'max:255'],
            'code' => [
                'required',
                'string',
                'max:255',
                Rule::unique('book_cases', 'code')
                    ->where(fn ($query) => $query->where('location_id', $this->input('location_id')))
                    ->ignore($this->route('book_case'))
                    ->withoutTrashed(),
            ],
            'type' => ['required', 'string', 'max:100'],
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
            'location_id.required' => 'La ubicación del estante es obligatoria.',
            'location_id.integer' => 'La ubicación seleccionada no es válida.',
            'location_id.exists' => 'La ubicación seleccionada no existe o está inactiva.',
            'name.required' => 'El nombre del estante es obligatorio.',
            'name.max' => 'El nombre no puede exceder los :max caracteres.',
            'code.required' => 'El código del estante es obligatorio.',
            'code.max' => 'El código no puede exceder los :max caracteres.',
            'code.unique' => 'Ya existe un estante registrado con este código en la ubicación seleccionada.',
            'type.required' => 'El tipo del estante es obligatorio.',
            'type.max' => 'El tipo no puede exceder los :max caracteres.',
            'status.boolean' => 'El estado seleccionado no es válido.',
        ];
    }
}
