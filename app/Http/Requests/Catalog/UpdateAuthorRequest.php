<?php

declare(strict_types=1);

namespace App\Http\Requests\Catalog;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAuthorRequest extends FormRequest
{
    /**
     * Determina si el usuario esta autorizado para realizar esta solicitud.
     *
     * La autorizacion real la aplican el middleware 'check_permission' de la ruta;
     * aqui se permite el paso para validar.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Obtiene las reglas de validacion que aplican a la solicitud.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('authors', 'name')->ignore($this->route('author'))->withoutTrashed()],
            'code' => ['required', 'string', 'max:255', Rule::unique('authors', 'code')->ignore($this->route('author'))->withoutTrashed()],
            'status' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * Obtiene los mensajes de validacion personalizados.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'El nombre del autor es obligatorio.',
            'name.max' => 'El nombre no puede exceder los :max caracteres.',
            'name.unique' => 'Ya existe un autor registrado con este nombre.',
            'code.required' => 'El codigo del autor es obligatorio.',
            'code.max' => 'El codigo no puede exceder los :max caracteres.',
            'code.unique' => 'Ya existe un autor registrado con este codigo.',
            'status.boolean' => 'El estado seleccionado no es valido.',
        ];
    }
}
