<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:255'],
            'second_name' => ['nullable', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'second_last_name' => ['nullable', 'string', 'max:255'],
            'cedula' => ['required', 'string', 'max:20', Rule::unique('users', 'identification_number')->ignore($this->route('user')->id)->withoutTrashed()],
            'telefono' => ['nullable', 'string', 'max:20'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->route('user')->id)->withoutTrashed()],
            'password' => ['nullable', 'string', 'confirmed', 'min:8'],
            'role_id' => ['required', 'exists:roles,id'],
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
            'name.required' => 'El nombre es obligatorio.',
            'name.max' => 'El nombre no puede exceder los :max caracteres.',
            'last_name.required' => 'El apellido es obligatorio.',
            'last_name.max' => 'El apellido no puede exceder los :max caracteres.',
            'cedula.required' => 'La cedula es obligatoria.',
            'cedula.max' => 'La cedula no puede exceder los :max caracteres.',
            'cedula.unique' => 'Ya existe un usuario registrado con esta cedula.',
            'telefono.max' => 'El telefono no puede exceder los :max caracteres.',
            'email.required' => 'El correo electronico es obligatorio.',
            'email.email' => 'El correo electronico debe ser una direccion valida.',
            'email.max' => 'El correo electronico no puede exceder los :max caracteres.',
            'email.unique' => 'Ya existe un usuario registrado con este correo electronico.',
            'password.min' => 'La contrasena debe tener al menos :min caracteres.',
            'password.confirmed' => 'La confirmacion de la contrasena no coincide.',
            'role_id.required' => 'El rol es obligatorio.',
            'role_id.exists' => 'El rol seleccionado no es valido.',
        ];
    }
}
