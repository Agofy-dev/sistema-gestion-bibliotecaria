<?php

declare(strict_types=1);

namespace App\Http\Requests\Catalogo;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ActualizarLibroRequest extends FormRequest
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
            'titulo' => ['required', 'string', 'max:255'],
            'edicion' => ['nullable', 'string', 'max:60'],
            'ciudad_publicacion' => ['nullable', 'string', 'max:100'],
            'editorial' => ['nullable', 'string', 'max:150'],
            'anio_publicacion' => ['nullable', 'integer', 'between:1000,'.(now()->year + 1)],
            'numero_paginas' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'volumen' => ['nullable', 'string', 'max:30'],
            'isbn' => [
                'nullable',
                'string',
                'max:13',
                Rule::unique('libros', 'isbn')->ignore($this->route('libro'))->withoutTrashed(),
            ],
            'observaciones' => ['nullable', 'string'],
            'codigo_dewey_cutter' => ['nullable', 'string', 'max:40'],
            'imagen_portada' => ['nullable', 'string', 'max:255'],
            'autores' => ['nullable', 'array'],
            'autores.*' => ['integer', Rule::exists('autores', 'id')->whereNull('deleted_at')],
            'categorias' => ['nullable', 'array'],
            'categorias.*' => ['integer', Rule::exists('categorias_libro', 'id')->whereNull('deleted_at')],
            'colecciones' => ['nullable', 'array'],
            'colecciones.*' => ['integer', Rule::exists('colecciones_libro', 'id')->whereNull('deleted_at')],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'titulo.required' => 'El título del libro es obligatorio.',
            'titulo.max' => 'El título no puede exceder los :max caracteres.',
            'edicion.max' => 'La edición no puede exceder los :max caracteres.',
            'ciudad_publicacion.max' => 'La ciudad no puede exceder los :max caracteres.',
            'editorial.max' => 'La editorial no puede exceder los :max caracteres.',
            'anio_publicacion.integer' => 'El año de publicación debe ser un número entero.',
            'anio_publicacion.between' => 'El año de publicación debe estar entre :min y :max.',
            'numero_paginas.integer' => 'El número de páginas debe ser un número entero.',
            'numero_paginas.min' => 'El número de páginas debe ser mayor que cero.',
            'volumen.max' => 'El tomo/volumen no puede exceder los :max caracteres.',
            'isbn.max' => 'El ISBN no puede exceder los :max caracteres.',
            'isbn.unique' => 'Ya existe un libro registrado con este ISBN.',
            'codigo_dewey_cutter.max' => 'La signatura Dewey/Cutter no puede exceder los :max caracteres.',
            'imagen_portada.max' => 'La ruta de la portada no puede exceder los :max caracteres.',
            'autores.array' => 'Los autores deben enviarse como una lista.',
            'autores.*.exists' => 'Uno de los autores seleccionados no existe o está inactivo.',
            'categorias.array' => 'Las categorías deben enviarse como una lista.',
            'categorias.*.exists' => 'Una de las categorías seleccionadas no existe o está inactiva.',
            'colecciones.array' => 'Las colecciones deben enviarse como una lista.',
            'colecciones.*.exists' => 'Una de las colecciones seleccionadas no existe o está inactiva.',
        ];
    }
}
