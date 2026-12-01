<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Registro público (CU-01).
 *
 * Usa los campos españoles del esquema `usuarios`; `Auth/RegisteredUserController`
 * conserva su nombre de clase Breeze pero consume este request.
 */
class RegistrarUsuarioRequest extends FormRequest
{
    /**
     * Determina si el usuario esta autorizado para realizar esta solicitud.
     *
     * La autorizacion real la aplican el middleware `verificar_permiso` de la
     * ruta y el middleware del controlador; aqui se permite el paso para validar.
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
            'primer_nombre' => ['required', 'string', 'max:255'],
            'segundo_nombre' => ['required', 'string', 'max:255'],
            'primer_apellido' => ['required', 'string', 'max:255'],
            'segundo_apellido' => ['required', 'string', 'max:255'],
            'cedula' => ['required', 'string', 'max:20', Rule::unique('usuarios', 'cedula')->withoutTrashed()],
            'telefono' => ['nullable', 'string', 'max:20'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('usuarios', 'email')->withoutTrashed()],
            'password' => ['required', 'confirmed', 'min:8'],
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
            'primer_nombre.required' => 'El nombre es obligatorio.',
            'primer_nombre.max' => 'El nombre no puede exceder los :max caracteres.',
            'segundo_nombre.required' => 'El segundo nombre es obligatorio.',
            'segundo_nombre.max' => 'El segundo nombre no puede exceder los :max caracteres.',
            'primer_apellido.required' => 'El apellido es obligatorio.',
            'primer_apellido.max' => 'El apellido no puede exceder los :max caracteres.',
            'segundo_apellido.required' => 'El segundo apellido es obligatorio.',
            'segundo_apellido.max' => 'El segundo apellido no puede exceder los :max caracteres.',
            'cedula.required' => 'La cedula es obligatoria.',
            'cedula.max' => 'La cedula no puede exceder los :max caracteres.',
            'cedula.unique' => 'Ya existe un usuario registrado con esta cedula.',
            'telefono.max' => 'El telefono no puede exceder los :max caracteres.',
            'email.required' => 'El correo electronico es obligatorio.',
            'email.email' => 'El correo electronico debe ser una direccion valida.',
            'email.max' => 'El correo electronico no puede exceder los :max caracteres.',
            'email.unique' => 'Ya existe un usuario registrado con este correo electronico.',
            'password.required' => 'La contrasena es obligatoria.',
            'password.min' => 'La contrasena debe tener al menos :min caracteres.',
            'password.confirmed' => 'La confirmacion de la contrasena no coincide.',
        ];
    }
}
