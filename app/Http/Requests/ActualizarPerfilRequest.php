<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Usuario;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ActualizarPerfilRequest extends FormRequest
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
            'segundo_nombre' => ['nullable', 'string', 'max:255'],
            'primer_apellido' => ['required', 'string', 'max:255'],
            'segundo_apellido' => ['nullable', 'string', 'max:255'],
            'cedula' => ['required', 'string', 'max:20', Rule::unique('usuarios', 'cedula')->ignore($this->user()->id)->withoutTrashed()],
            'telefono' => ['nullable', 'string', 'max:20'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique(Usuario::class)->ignore($this->user()->id)],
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
            'primer_apellido.required' => 'El apellido es obligatorio.',
            'primer_apellido.max' => 'El apellido no puede exceder los :max caracteres.',
            'cedula.required' => 'La cedula es obligatoria.',
            'cedula.max' => 'La cedula no puede exceder los :max caracteres.',
            'cedula.unique' => 'Ya existe un usuario registrado con esta cedula.',
            'telefono.max' => 'El telefono no puede exceder los :max caracteres.',
            'email.required' => 'El correo electronico es obligatorio.',
            'email.email' => 'El correo electronico debe ser una direccion valida.',
            'email.max' => 'El correo electronico no puede exceder los :max caracteres.',
            'email.unique' => 'Ya existe un usuario registrado con este correo electronico.',
        ];
    }
}
