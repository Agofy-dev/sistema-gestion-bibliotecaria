<?php

declare(strict_types=1);

namespace App\Http\Requests\Sanctions;

use App\Models\SanctionRule;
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
class UpdateSanctionRuleRequest extends FormRequest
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
            'gravedad' => ['required', 'string', Rule::in(array_keys(SanctionRule::SEVERITIES))],
            'tipo_medida' => ['required', 'string', Rule::in(array_keys(SanctionRule::MEASURES))],
            'dias_duracion' => [
                'nullable',
                'integer',
                'min:1',
                'max:3650',
                Rule::requiredIf(fn (): bool => $this->input('tipo_medida') === SanctionRule::MEASURE_SUSPENSION_TEMPORAL),
            ],
            'activa' => ['sometimes', 'boolean'],
            'permissions' => ['array'],
            'permissions.*' => ['integer', 'distinct', new LectorPermissionRule],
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
            'permissions.*.distinct' => 'No repita un permiso restringido.',
        ];
    }

    /**
     * @return array{conducta: string, gravedad: string, tipo_medida: string, dias_duracion: int|null, activa: bool, permissions: array<int, int>}
     */
    public function payload(): array
    {
        $data = $this->validated();

        $duration = $data['tipo_medida'] === SanctionRule::MEASURE_SUSPENSION_TEMPORAL
            ? (int) $data['dias_duracion']
            : null;

        return [
            'conducta' => $data['conducta'],
            'gravedad' => $data['gravedad'],
            'tipo_medida' => $data['tipo_medida'],
            'dias_duracion' => $duration,
            'activa' => $this->boolean('activa'),
            'permissions' => array_map('intval', $data['permissions'] ?? []),
        ];
    }
}
