<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePermissionRequest extends FormRequest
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
            'module' => [
                'required', 'string', 'max:100',
                Rule::unique('permissions')
                    ->ignore($this->route('permission')->id)
                    ->where(fn ($query) => $query->where('action', $this->input('action'))),
            ],
            'action' => ['required', 'string', 'in:create,read,update,delete'],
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
            'name.required' => 'El nombre del permiso es obligatorio.',
            'name.max' => 'El nombre no puede exceder los :max caracteres.',
            'module.required' => 'El modulo es obligatorio.',
            'module.max' => 'El modulo no puede exceder los :max caracteres.',
            'module.unique' => 'Ya existe un permiso registrado para este modulo y accion.',
            'action.required' => 'La accion es obligatoria.',
            'action.in' => 'La accion seleccionada no es valida.',
        ];
    }
}
