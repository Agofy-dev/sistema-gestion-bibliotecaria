<?php

declare(strict_types=1);

namespace App\Http\Requests\Reportes;

use Illuminate\Validation\Rule;

/**
 * F6-T3 · Exportación del historial filtrado (PDF/Excel).
 */
class ExportarHistorialRequest extends ListarHistorialRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'formato' => ['required', 'string', Rule::in(['pdf', 'excel'])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...parent::messages(),
            'formato.required' => 'Seleccione un formato de exportación.',
            'formato.in' => 'El formato debe ser PDF o Excel.',
        ];
    }
}
