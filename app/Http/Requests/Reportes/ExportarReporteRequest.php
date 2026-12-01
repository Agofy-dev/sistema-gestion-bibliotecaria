<?php

declare(strict_types=1);

namespace App\Http\Requests\Reportes;

use App\Services\Reportes\GeneradorReportes;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * F6-T2 · Parámetros de exportación de reportes (CU-18).
 */
class ExportarReporteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'tipo' => ['required', 'string', Rule::in(array_keys(GeneradorReportes::TIPOS))],
            'formato' => ['required', 'string', Rule::in(['pdf', 'excel'])],
            'desde' => ['nullable', 'date'],
            'hasta' => ['nullable', 'date', 'after_or_equal:desde'],
            'estado' => ['nullable', 'string', 'max:50'],
            'entidad' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'tipo.required' => 'Seleccione un tipo de reporte.',
            'tipo.in' => 'El tipo de reporte seleccionado no es válido.',
            'formato.required' => 'Seleccione un formato de exportación.',
            'formato.in' => 'El formato debe ser PDF o Excel.',
            'desde.date' => 'La fecha inicial no es válida.',
            'hasta.date' => 'La fecha final no es válida.',
            'hasta.after_or_equal' => 'La fecha final no puede ser anterior a la fecha inicial.',
            'entidad.integer' => 'La entidad relacionada debe ser un identificador numérico.',
            'entidad.min' => 'La entidad relacionada debe ser un identificador válido.',
        ];
    }

    /**
     * El estado debe pertenecer al dominio del tipo de reporte elegido.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $tipo = (string) $this->input('tipo');
            $estado = $this->input('estado');

            if (! is_string($estado) || $estado === '') {
                return;
            }

            $permitidos = app(GeneradorReportes::class)->estados($tipo);

            if (! array_key_exists($estado, $permitidos)) {
                $validator->errors()->add(
                    'estado',
                    'El estado seleccionado no corresponde al tipo de reporte.'
                );
            }
        });
    }
}
