<?php

declare(strict_types=1);

namespace App\Http\Requests\Sanctions;

use App\Models\Reading;
use App\Models\Role;
use App\Models\User;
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
        $lectorRoleId = Role::byKey('lector')?->id;

        return [
            'reader_user_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')
                    ->whereNull('deleted_at')
                    ->when($lectorRoleId !== null, fn ($rule) => $rule->where('role_id', $lectorRoleId)),
            ],
            'occurred_at' => ['required', 'date', 'before_or_equal:now'],
            'description' => ['required', 'string', 'max:5000'],
            'observations' => ['nullable', 'string', 'max:5000'],
            'reading_id' => [
                'nullable',
                'integer',
                Rule::exists('readings', 'id'),
            ],
            'book_copy_id' => [
                'nullable',
                'integer',
                Rule::exists('book_copies', 'id')->whereNull('deleted_at'),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reader_user_id.required' => 'Debe seleccionar el lector involucrado.',
            'reader_user_id.exists' => 'El lector seleccionado no existe, está dado de baja o no tiene rol Lector.',
            'occurred_at.required' => 'Debe indicar la fecha y hora del hecho.',
            'occurred_at.before_or_equal' => 'La fecha del hecho no puede estar en el futuro.',
            'description.required' => 'Debe describir el hecho ocurrido.',
            'description.max' => 'La descripción no puede exceder los :max caracteres.',
            'observations.max' => 'Las observaciones no pueden exceder los :max caracteres.',
            'reading_id.exists' => 'La lectura seleccionada no existe.',
            'book_copy_id.exists' => 'El ejemplar seleccionado no existe o fue dado de baja.',
        ];
    }

    protected function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $readingId = $this->input('reading_id');
            $bookCopyId = $this->input('book_copy_id');

            if ($readingId === null || $bookCopyId === null) {
                return;
            }

            /** @var Reading|null $reading */
            $reading = Reading::query()->find($readingId);

            if ($reading === null) {
                return;
            }

            if ((int) $reading->book_copy_id !== (int) $bookCopyId) {
                $validator->errors()->add(
                    'book_copy_id',
                    'El ejemplar indicado no forma parte de la lectura seleccionada.'
                );

                return;
            }

            if ((int) $reading->reader_user_id !== (int) $this->input('reader_user_id')) {
                $validator->errors()->add(
                    'reading_id',
                    'La lectura seleccionada pertenece a otro lector.'
                );
            }
        });
    }
}
