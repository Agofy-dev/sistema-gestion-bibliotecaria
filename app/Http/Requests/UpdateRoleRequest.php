<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRoleRequest extends FormRequest
{
    /**
     * Determina si el usuario esta autorizado para realizar esta solicitud.
     *
     * La autorizacion real la aplican el middleware 'admin' de la ruta y
     * el middleware del controlador; aqui se permite el paso para validar.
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
            'key' => ['required', 'string', 'max:100', 'regex:/^[a-z0-9_]+$/', Rule::unique('roles', 'key')->ignore($this->route('role')->id)->withoutTrashed()],
            'name' => ['required', 'string', 'max:255', Rule::unique('roles', 'name')->ignore($this->route('role')->id)->withoutTrashed()],
            'description' => ['required', 'string', 'max:255'],
            'status' => ['sometimes', 'boolean'],
            'permissions' => ['sometimes', 'array'],
            'permissions.*' => ['integer', 'exists:permissions,id'],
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
            'key.required' => 'La clave del rol es obligatoria.',
            'key.max' => 'La clave no puede exceder los :max caracteres.',
            'key.regex' => 'La clave solo puede contener minusculas, numeros y guiones bajos.',
            'key.unique' => 'Ya existe un rol registrado con esta clave.',
            'name.required' => 'El nombre del rol es obligatorio.',
            'name.max' => 'El nombre no puede exceder los :max caracteres.',
            'name.unique' => 'Ya existe un rol registrado con este nombre.',
            'description.required' => 'La descripcion es obligatoria.',
            'description.max' => 'La descripcion no puede exceder los :max caracteres.',
            'status.boolean' => 'El estado seleccionado no es valido.',
            'permissions.array' => 'Los permisos deben ser un arreglo.',
            'permissions.exists' => 'Uno o mas permisos seleccionados no son validos.',
        ];
    }
}
