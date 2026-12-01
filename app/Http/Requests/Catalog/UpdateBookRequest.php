<?php

declare(strict_types=1);

namespace App\Http\Requests\Catalog;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBookRequest extends FormRequest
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
            'title' => ['required', 'string', 'max:255'],
            'edition' => ['nullable', 'string', 'max:60'],
            'publication_city' => ['nullable', 'string', 'max:100'],
            'publisher' => ['nullable', 'string', 'max:150'],
            'publication_year' => ['nullable', 'integer', 'between:1000,'.(now()->year + 1)],
            'page_count' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'volume' => ['nullable', 'string', 'max:30'],
            'isbn' => [
                'nullable',
                'string',
                'max:13',
                Rule::unique('books', 'isbn')->ignore($this->route('book'))->withoutTrashed(),
            ],
            'observations' => ['nullable', 'string'],
            'dewey_cutter' => ['nullable', 'string', 'max:40'],
            'imagen_portada' => ['nullable', 'string', 'max:255'],
            'authors' => ['nullable', 'array'],
            'authors.*' => ['integer', Rule::exists('authors', 'id')->whereNull('deleted_at')],
            'categories' => ['nullable', 'array'],
            'categories.*' => ['integer', Rule::exists('book_categories', 'id')->whereNull('deleted_at')],
            'collections' => ['nullable', 'array'],
            'collections.*' => ['integer', Rule::exists('book_collections', 'id')->whereNull('deleted_at')],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'El título del libro es obligatorio.',
            'title.max' => 'El título no puede exceder los :max caracteres.',
            'edition.max' => 'La edición no puede exceder los :max caracteres.',
            'publication_city.max' => 'La ciudad no puede exceder los :max caracteres.',
            'publisher.max' => 'La editorial no puede exceder los :max caracteres.',
            'publication_year.integer' => 'El año de publicación debe ser un número entero.',
            'publication_year.between' => 'El año de publicación debe estar entre :min y :max.',
            'page_count.integer' => 'El número de páginas debe ser un número entero.',
            'page_count.min' => 'El número de páginas debe ser mayor que cero.',
            'volume.max' => 'El tomo/volumen no puede exceder los :max caracteres.',
            'isbn.max' => 'El ISBN no puede exceder los :max caracteres.',
            'isbn.unique' => 'Ya existe un libro registrado con este ISBN.',
            'dewey_cutter.max' => 'La signatura Dewey/Cutter no puede exceder los :max caracteres.',
            'imagen_portada.max' => 'La ruta de la portada no puede exceder los :max caracteres.',
            'authors.array' => 'Los autores deben enviarse como una lista.',
            'authors.*.exists' => 'Uno de los autores seleccionados no existe o está inactivo.',
            'categories.array' => 'Las categorías deben enviarse como una lista.',
            'categories.*.exists' => 'Una de las categorías seleccionadas no existe o está inactiva.',
            'collections.array' => 'Las colecciones deben enviarse como una lista.',
            'collections.*.exists' => 'Una de las colecciones seleccionadas no existe o está inactiva.',
        ];
    }
}
