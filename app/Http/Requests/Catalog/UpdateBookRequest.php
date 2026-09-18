<?php

declare(strict_types=1);

namespace App\Http\Requests\Catalog;

use App\Models\Book;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBookRequest extends FormRequest
{
    /**
     * Determina si el usuario esta autorizado para realizar esta solicitud.
     *
     * La autorizacion real la aplica el middleware 'check_permission' de la ruta;
     * aqui se permite el paso para validar.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Obtiene las reglas de validacion que aplican a la solicitud.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'titulo' => ['required', 'string', 'max:255'],
            'isbn' => ['required', 'string', 'max:20', Rule::unique('books', 'isbn')->ignore($this->route('book'))->withoutTrashed()],
            'descripcion' => ['nullable', 'string'],
            'imagen_portada' => ['nullable', 'string', 'max:255'],
            'stock' => ['required', 'integer', 'min:0'],
            'estado' => ['required', 'string', Rule::in([Book::STATUS_DISPONIBLE, Book::STATUS_PRESTADO, Book::STATUS_RESERVADO, Book::STATUS_INACTIVO])],
            'book_collection_id' => ['nullable', 'integer', Rule::exists('book_collections', 'id')->whereNull('deleted_at')],
            'authors' => ['nullable', 'array'],
            'authors.*' => ['integer', Rule::exists('authors', 'id')->whereNull('deleted_at')],
            'categories' => ['nullable', 'array'],
            'categories.*' => ['integer', Rule::exists('book_categories', 'id')->whereNull('deleted_at')],
        ];
    }

    /**
     * Obtiene los mensajes de validacion personalizados.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'titulo.required' => 'El título del libro es obligatorio.',
            'titulo.max' => 'El título no puede exceder los :max caracteres.',
            'isbn.required' => 'El ISBN del libro es obligatorio.',
            'isbn.max' => 'El ISBN no puede exceder los :max caracteres.',
            'isbn.unique' => 'Ya existe un libro registrado con este ISBN.',
            'stock.required' => 'El stock del libro es obligatorio.',
            'stock.integer' => 'El stock debe ser un número entero.',
            'stock.min' => 'El stock no puede ser negativo.',
            'estado.required' => 'El estado del libro es obligatorio.',
            'estado.in' => 'El estado seleccionado no es válido.',
            'book_collection_id.exists' => 'La colección seleccionada no existe o está inactiva.',
            'authors.array' => 'Los autores deben enviarse como una lista.',
            'authors.*.exists' => 'Uno de los autores seleccionados no existe o está inactivo.',
            'categories.array' => 'Las categorías deben enviarse como una lista.',
            'categories.*.exists' => 'Una de las categorías seleccionadas no existe o está inactiva.',
        ];
    }
}
