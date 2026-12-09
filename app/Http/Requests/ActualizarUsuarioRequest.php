<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Support\PatronesValidacion;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ActualizarUsuarioRequest extends FormRequest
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
     * Normaliza los datos personales antes de validarlos.
     */
    protected function prepareForValidation(): void
    {
        $this->merge(PatronesValidacion::normalizar($this->only([
            'primer_nombre',
            'segundo_nombre',
            'primer_apellido',
            'segundo_apellido',
            'cedula',
            'telefono',
            'email',
        ])));
    }

    /**
     * Obtiene las reglas de validacion que aplican a la solicitud.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'primer_nombre' => ['required', 'string', 'max:255', 'regex:'.PatronesValidacion::NOMBRE],
            'segundo_nombre' => ['nullable', 'string', 'max:255', 'regex:'.PatronesValidacion::NOMBRE],
            'primer_apellido' => ['required', 'string', 'max:255', 'regex:'.PatronesValidacion::NOMBRE],
            'segundo_apellido' => ['nullable', 'string', 'max:255', 'regex:'.PatronesValidacion::NOMBRE],
            'cedula' => ['required', 'string', 'max:20', 'regex:'.PatronesValidacion::CEDULA, Rule::unique('usuarios', 'cedula')->ignore($this->route('usuario')->id)->withoutTrashed()],
            'telefono' => ['nullable', 'string', 'max:20', 'regex:'.PatronesValidacion::TELEFONO],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('usuarios', 'email')->ignore($this->route('usuario')->id)->withoutTrashed()],
            'password' => ['nullable', 'string', 'confirmed', 'min:8'],
            'rol_id' => ['required', 'exists:roles,id'],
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
            'primer_nombre.regex' => 'El nombre solo puede contener letras, espacios, guion y apostrofo.',
            'segundo_nombre.regex' => 'El segundo nombre solo puede contener letras, espacios, guion y apostrofo.',
            'primer_apellido.required' => 'El apellido es obligatorio.',
            'primer_apellido.max' => 'El apellido no puede exceder los :max caracteres.',
            'primer_apellido.regex' => 'El apellido solo puede contener letras, espacios, guion y apostrofo.',
            'segundo_apellido.regex' => 'El segundo apellido solo puede contener letras, espacios, guion y apostrofo.',
            'cedula.required' => 'La cedula es obligatoria.',
            'cedula.max' => 'La cedula no puede exceder los :max caracteres.',
            'cedula.regex' => 'La cedula debe tener el formato venezolano, por ejemplo V-12345678.',
            'cedula.unique' => 'Ya existe un usuario registrado con esta cedula.',
            'telefono.max' => 'El telefono no puede exceder los :max caracteres.',
            'telefono.regex' => 'El telefono debe ser un movil venezolano, por ejemplo 0414-1234567.',
            'email.required' => 'El correo electronico es obligatorio.',
            'email.email' => 'El correo electronico debe ser una direccion valida.',
            'email.max' => 'El correo electronico no puede exceder los :max caracteres.',
            'email.unique' => 'Ya existe un usuario registrado con este correo electronico.',
            'password.min' => 'La contrasena debe tener al menos :min caracteres.',
            'password.confirmed' => 'La confirmacion de la contrasena no coincide.',
            'rol_id.required' => 'El rol es obligatorio.',
            'rol_id.exists' => 'El rol seleccionado no es valido.',
        ];
    }
}
