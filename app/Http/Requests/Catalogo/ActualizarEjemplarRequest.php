<?php

declare(strict_types=1);

namespace App\Http\Requests\Catalogo;

use App\Models\Donacion;
use App\Models\Ejemplar;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ActualizarEjemplarRequest extends FormRequest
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
            'libro_id' => ['required', 'integer', Rule::exists('libros', 'id')->whereNull('deleted_at')],
            'donacion_id' => [
                'nullable',
                'integer',
                Rule::exists('donaciones', 'id')
                    ->where('estado', Donacion::ESTADO_ACEPTADA)
                    ->where(function ($query): void {
                        // Encabezado bibliográfico (contrato previo) o donación
                        // mixta con al menos un renglón bibliográfico.
                        $query->where('tipo_donacion', Donacion::TIPO_BIBLIOGRAFICA)
                            ->orWhereExists(function ($subconsulta): void {
                                $subconsulta->selectRaw('1')
                                    ->from('renglones_donacion')
                                    ->whereColumn('renglones_donacion.donacion_id', 'donaciones.id')
                                    ->where('renglones_donacion.tipo', Donacion::TIPO_BIBLIOGRAFICA);
                            });
                    }),
            ],
            'es_restringido' => ['sometimes', 'boolean'],
            'estado_operativo' => [
                'required',
                'string',
                Rule::in([Ejemplar::ESTADO_ACTIVO, Ejemplar::ESTADO_PERDIDO, Ejemplar::ESTADO_DE_BAJA]),
            ],
            'cota' => [
                'required',
                'string',
                'max:255',
                Rule::unique('ejemplares', 'cota')->ignore($this->route('ejemplar'))->withoutTrashed(),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'libro_id.required' => 'El libro es obligatorio.',
            'libro_id.exists' => 'El libro seleccionado no existe o está inactivo.',
            'donacion_id.integer' => 'La donación seleccionada no es válida.',
            'donacion_id.exists' => 'Solo se puede vincular una donación bibliográfica en estado aceptada.',
            'es_restringido.boolean' => 'La restricción del ejemplar no es válida.',
            'estado_operativo.required' => 'El estado operativo es obligatorio.',
            'estado_operativo.in' => 'El estado operativo seleccionado no es válido.',
            'cota.required' => 'La cota es obligatoria.',
            'cota.max' => 'La cota no puede exceder los :max caracteres.',
            'cota.unique' => 'Ya existe un ejemplar registrado con esta cota.',
        ];
    }
}
