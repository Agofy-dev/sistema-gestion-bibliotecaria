<?php

declare(strict_types=1);

namespace App\Http\Requests\Sanciones;

use App\Models\ReglaSancion;
use App\Rules\LectorPermissionRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Edición de reglas de sanción (RF-21).
 *
 * Modificar o desactivar una regla no altera las sanciones ya aplicadas,
 * porque cada sanción conserva su snapshot. Por eso la regla solo se
 * desactiva (`activa = false`); no existe borrado.
 */
class ActualizarReglaSancionRequest extends FormRequest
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
        return [
            'conducta' => ['required', 'string', 'max:255'],
            'gravedad' => ['required', 'string', Rule::in(array_keys(ReglaSancion::GRAVEDADES))],
            'tipo_medida' => ['required', 'string', Rule::in(array_keys(ReglaSancion::MEDIDAS))],
            'dias_duracion' => [
                'nullable',
                'integer',
                'min:1',
                'max:3650',
                Rule::requiredIf(fn (): bool => $this->input('tipo_medida') === ReglaSancion::MEDIDA_SUSPENSION_TEMPORAL),
            ],
            'activa' => ['sometimes', 'boolean'],
            'permisos' => ['array'],
            'permisos.*' => ['integer', 'distinct', new LectorPermissionRule],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'conducta.required' => 'Debe indicar la conducta o hecho.',
            'conducta.max' => 'La conducta no puede exceder los :max caracteres.',
            'gravedad.required' => 'Debe seleccionar la gravedad.',
            'gravedad.in' => 'La gravedad debe ser BAJO, MEDIO o ALTO.',
            'tipo_medida.required' => 'Debe seleccionar una medida.',
            'tipo_medida.in' => 'La medida seleccionada no es válida.',
            'dias_duracion.required' => 'La suspensión temporal exige una duración en días.',
            'dias_duracion.integer' => 'La duración debe ser un número entero de días.',
            'dias_duracion.min' => 'La duración debe ser de al menos 1 día.',
            'dias_duracion.max' => 'La duración no puede exceder los :max días.',
            'permisos.*.distinct' => 'No repita un permiso restringido.',
        ];
    }

    /**
     * @return array{conducta: string, gravedad: string, tipo_medida: string, dias_duracion: int|null, activa: bool, permisos: array<int, int>}
     */
    public function datos(): array
    {
        $datos = $this->validated();

        $duracion = $datos['tipo_medida'] === ReglaSancion::MEDIDA_SUSPENSION_TEMPORAL
            ? (int) $datos['dias_duracion']
            : null;

        return [
            'conducta' => $datos['conducta'],
            'gravedad' => $datos['gravedad'],
            'tipo_medida' => $datos['tipo_medida'],
            'dias_duracion' => $duracion,
            'activa' => $this->boolean('activa'),
            'permisos' => array_map('intval', $datos['permisos'] ?? []),
        ];
    }
}
