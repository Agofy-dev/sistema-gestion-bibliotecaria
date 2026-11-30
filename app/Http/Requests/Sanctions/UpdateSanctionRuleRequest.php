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
 * desactiva (`is_active = false`); no existe borrado.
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
            'conduct' => ['required', 'string', 'max:255'],
            'severity' => ['required', 'string', Rule::in(array_keys(SanctionRule::SEVERITIES))],
            'measure_type' => ['required', 'string', Rule::in(array_keys(SanctionRule::MEASURES))],
            'duration_days' => [
                'nullable',
                'integer',
                'min:1',
                'max:3650',
                Rule::requiredIf(fn (): bool => $this->input('measure_type') === SanctionRule::MEASURE_SUSPENSION_TEMPORAL),
            ],
            'is_active' => ['sometimes', 'boolean'],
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
            'conduct.required' => 'Debe indicar la conducta o hecho.',
            'conduct.max' => 'La conducta no puede exceder los :max caracteres.',
            'severity.required' => 'Debe seleccionar la gravedad.',
            'severity.in' => 'La gravedad debe ser BAJO, MEDIO o ALTO.',
            'measure_type.required' => 'Debe seleccionar una medida.',
            'measure_type.in' => 'La medida seleccionada no es válida.',
            'duration_days.required' => 'La suspensión temporal exige una duración en días.',
            'duration_days.integer' => 'La duración debe ser un número entero de días.',
            'duration_days.min' => 'La duración debe ser de al menos 1 día.',
            'duration_days.max' => 'La duración no puede exceder los :max días.',
            'permissions.*.distinct' => 'No repita un permiso restringido.',
        ];
    }

    /**
     * @return array{conduct: string, severity: string, measure_type: string, duration_days: int|null, is_active: bool, permissions: array<int, int>}
     */
    public function payload(): array
    {
        $data = $this->validated();

        $duration = $data['measure_type'] === SanctionRule::MEASURE_SUSPENSION_TEMPORAL
            ? (int) $data['duration_days']
            : null;

        return [
            'conduct' => $data['conduct'],
            'severity' => $data['severity'],
            'measure_type' => $data['measure_type'],
            'duration_days' => $duration,
            'is_active' => $this->boolean('is_active'),
            'permissions' => array_map('intval', $data['permissions'] ?? []),
        ];
    }
}
