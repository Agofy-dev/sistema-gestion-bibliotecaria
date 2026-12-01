<?php

declare(strict_types=1);

namespace App\Http\Requests\Sanctions;

use App\Models\Lectura;
use App\Models\Rol;
use App\Models\Usuario;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Alta de incidencias (RF-20).
 *
 * La lectura y el ejemplar son opcionales. Cuando ambos se informan deben
 * corresponder entre sí, y la lectura, si existe, debe pertenecer al lector
 * indicado: la incidencia es individual y el hecho se documenta sobre el uso
 * real del ejemplar.
 */
class StoreIncidentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $lectorRoleId = Rol::porClave('lector')?->id;

        return [
            'lector_id' => [
                'required',
                'integer',
                Rule::exists('usuarios', 'id')
                    ->whereNull('deleted_at')
                    ->when($lectorRoleId !== null, fn ($rule) => $rule->where('rol_id', $lectorRoleId)),
            ],
            'ocurrida_en' => ['required', 'date', 'before_or_equal:now'],
            'descripcion' => ['required', 'string', 'max:5000'],
            'observaciones' => ['nullable', 'string', 'max:5000'],
            'lectura_id' => [
                'nullable',
                'integer',
                Rule::exists('lecturas', 'id'),
            ],
            'ejemplar_id' => [
                'nullable',
                'integer',
                Rule::exists('ejemplares', 'id')->whereNull('deleted_at'),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'lector_id.required' => 'Debe seleccionar el lector involucrado.',
            'lector_id.exists' => 'El lector seleccionado no existe, está dado de baja o no tiene rol Lector.',
            'ocurrida_en.required' => 'Debe indicar la fecha y hora del hecho.',
            'ocurrida_en.before_or_equal' => 'La fecha del hecho no puede estar en el futuro.',
            'descripcion.required' => 'Debe describir el hecho ocurrido.',
            'descripcion.max' => 'La descripción no puede exceder los :max caracteres.',
            'observaciones.max' => 'Las observaciones no pueden exceder los :max caracteres.',
            'lectura_id.exists' => 'La lectura seleccionada no existe.',
            'ejemplar_id.exists' => 'El ejemplar seleccionado no existe o fue dado de baja.',
        ];
    }

    protected function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $readingId = $this->input('lectura_id');
            $ejemplarId = $this->input('ejemplar_id');

            if ($readingId === null || $ejemplarId === null) {
                return;
            }

            /** @var Lectura|null $reading */
            $reading = Lectura::query()->find($readingId);

            if ($reading === null) {
                return;
            }

            if ((int) $reading->ejemplar_id !== (int) $ejemplarId) {
                $validator->errors()->add(
                    'ejemplar_id',
                    'El ejemplar indicado no forma parte de la lectura seleccionada.'
                );

                return;
            }

            if ((int) $reading->lector_id !== (int) $this->input('lector_id')) {
                $validator->errors()->add(
                    'lectura_id',
                    'La lectura seleccionada pertenece a otro lector.'
                );
            }
        });
    }
}
