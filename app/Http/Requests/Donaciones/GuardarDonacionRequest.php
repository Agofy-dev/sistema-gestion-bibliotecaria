<?php

declare(strict_types=1);

namespace App\Http\Requests\Donaciones;

use App\Models\Donacion;
use App\Models\RenglonDonacion;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GuardarDonacionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Reglas base. El payload antiguo (encabezado con `tipo_donacion`,
     * `descripcion`, `monto` y `moneda`) sigue siendo válido; cuando llega
     * `renglones`, las reglas del encabezado se relajan y mandan las reglas
     * por renglón.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $reglas = [
            'donante_id' => [
                'required',
                'integer',
                Rule::exists('donantes', 'id')->whereNull('deleted_at'),
            ],
            'tipo_donacion' => [
                'required_without:renglones',
                'nullable',
                'string',
                Rule::in(array_keys(Donacion::tipos())),
            ],
            'recibida_en' => ['required', 'date'],
            'descripcion' => ['required_without:renglones', 'nullable', 'string', 'max:5000'],
            'observaciones' => ['nullable', 'string', 'max:2000'],
            'monto' => [
                'nullable',
                'required_if:tipo_donacion,'.Donacion::TIPO_MONETARIA,
                'numeric',
                'gt:0',
                'decimal:0,2',
            ],
            'moneda' => [
                'nullable',
                'required_if:tipo_donacion,'.Donacion::TIPO_MONETARIA,
                'string',
                Rule::in(array_keys(Donacion::monedas())),
            ],
            'renglones' => ['sometimes', 'array', 'min:1'],
        ];

        foreach (RenglonDonacion::reglas() as $campo => $reglasRenglon) {
            $reglas["renglones.*.{$campo}"] = $reglasRenglon;
        }

        return $reglas;
    }

    /**
     * Reglas cruzadas por renglón: autor en bibliográficas, cantidad en
     * libros y artículos, importe y moneda en monetarias.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $renglones = $this->input('renglones');

                if (! is_array($renglones)) {
                    return;
                }

                foreach (array_values($renglones) as $indice => $renglon) {
                    if (! is_array($renglon)) {
                        continue;
                    }

                    $campo = "renglones.{$indice}";
                    $tipo = $renglon['tipo'] ?? null;

                    if ($tipo === RenglonDonacion::TIPO_BIBLIOGRAFICA) {
                        $autor = $renglon['autor'] ?? null;

                        if (! is_string($autor) || trim($autor) === '') {
                            $this->agregarError($validator, "{$campo}.autor", 'El autor es obligatorio en los renglones bibliográficos.');
                        }
                    }

                    if (in_array($tipo, [RenglonDonacion::TIPO_BIBLIOGRAFICA, RenglonDonacion::TIPO_ARTICULOS], true)) {
                        $cantidad = $renglon['cantidad'] ?? null;

                        if ($cantidad === null || $cantidad === '') {
                            $this->agregarError($validator, "{$campo}.cantidad", 'La cantidad de libros o artículos es obligatoria.');
                        }
                    }

                    if ($tipo === RenglonDonacion::TIPO_MONETARIA) {
                        $monto = $renglon['monto'] ?? null;

                        if ($monto === null || $monto === '') {
                            $this->agregarError($validator, "{$campo}.monto", 'Las donaciones monetarias exigen un importe.');
                        }

                        $moneda = $renglon['moneda'] ?? null;

                        if ($moneda === null || $moneda === '') {
                            $this->agregarError($validator, "{$campo}.moneda", 'Las donaciones monetarias exigen una moneda.');
                        }
                    }
                }
            },
        ];
    }

    private function agregarError(Validator $validator, string $campo, string $mensaje): void
    {
        if (! $validator->errors()->has($campo)) {
            $validator->errors()->add($campo, $mensaje);
        }
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'donante_id.required' => 'El donante es obligatorio.',
            'donante_id.exists' => 'El donante seleccionado no existe o fue dado de baja.',
            'tipo_donacion.required_without' => 'El tipo de donación es obligatorio.',
            'tipo_donacion.in' => 'El tipo de donación seleccionado no es válido.',
            'recibida_en.required' => 'La fecha de recepción es obligatoria.',
            'recibida_en.date' => 'La fecha de recepción no es válida.',
            'descripcion.required_without' => 'La descripción de lo recibido es obligatoria.',
            'descripcion.max' => 'La descripción no puede exceder los :max caracteres.',
            'observaciones.max' => 'Las observaciones no pueden exceder los :max caracteres.',
            'monto.required_if' => 'Las donaciones monetarias exigen un importe.',
            'monto.numeric' => 'El importe debe ser un número.',
            'monto.gt' => 'El importe debe ser mayor que cero.',
            'monto.decimal' => 'El importe admite como máximo dos decimales.',
            'moneda.required_if' => 'Las donaciones monetarias exigen una moneda.',
            'moneda.in' => 'La moneda seleccionada no es válida.',
            'renglones.array' => 'Los renglones de la donación no son válidos.',
            'renglones.min' => 'La donación debe incluir al menos un renglón.',
            'renglones.*.tipo.required' => 'El tipo del renglón es obligatorio.',
            'renglones.*.tipo.in' => 'El tipo del renglón seleccionado no es válido.',
            'renglones.*.descripcion.required' => 'La descripción del renglón es obligatoria.',
            'renglones.*.descripcion.max' => 'La descripción del renglón no puede exceder los :max caracteres.',
            'renglones.*.autor.max' => 'El autor no puede exceder los :max caracteres.',
            'renglones.*.cantidad.integer' => 'La cantidad debe ser un número entero.',
            'renglones.*.cantidad.between' => 'La cantidad debe estar entre 1 y 1000.',
            'renglones.*.monto.numeric' => 'El importe del renglón debe ser un número.',
            'renglones.*.monto.gt' => 'El importe del renglón debe ser mayor que cero.',
            'renglones.*.monto.decimal' => 'El importe del renglón admite como máximo dos decimales.',
            'renglones.*.moneda.in' => 'La moneda del renglón no es válida.',
        ];
    }
}
