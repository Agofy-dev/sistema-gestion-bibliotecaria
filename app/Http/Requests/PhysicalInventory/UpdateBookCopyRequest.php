<?php

declare(strict_types=1);

namespace App\Http\Requests\PhysicalInventory;

use App\Models\BookCopy;
use App\Models\Donation;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBookCopyRequest extends FormRequest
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
                    ->where('tipo_donacion', Donation::TYPE_BIBLIOGRAFICA)
                    ->where('estado', Donation::STATUS_ACEPTADA),
            ],
            'es_restringido' => ['sometimes', 'boolean'],
            'estado_operativo' => [
                'required',
                'string',
                Rule::in([BookCopy::STATUS_ACTIVO, BookCopy::STATUS_PERDIDO, BookCopy::STATUS_DE_BAJA]),
            ],
            'codigo_barras' => [
                'required',
                'string',
                'max:255',
                Rule::unique('ejemplares', 'codigo_barras')->ignore($this->route('book_copy'))->withoutTrashed(),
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
            'codigo_barras.required' => 'El código de barras es obligatorio.',
            'codigo_barras.max' => 'El código de barras no puede exceder los :max caracteres.',
            'codigo_barras.unique' => 'Ya existe un ejemplar registrado con este código de barras.',
        ];
    }
}
