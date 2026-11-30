<x-app-layout>
    <div class="min-h-screen bg-paper py-10">
        <div class="mx-auto max-w-4xl space-y-6 px-4 sm:px-6 lg:px-8">

            <x-page-header
                eyebrow="Acervo y catálogo"
                title="Editar libro"
                :description="'Modifique los datos del libro «'.$book->titulo.'».'">
                @slot('breadcrumb')
                    <a href="{{ route('books.index') }}"
                        class="inline-flex items-center gap-1.5 text-muted transition-colors duration-150 hover:text-coffee">
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                        </svg>
                        Volver al catálogo de libros
                    </a>
                @endslot
            </x-page-header>

            <x-panel>
                <form method="POST" action="{{ route('books.update', $book) }}" class="space-y-6">
                    @csrf
                    @method('PUT')

                    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                        <div class="md:col-span-2">
                            <label for="titulo" class="block text-xs font-bold uppercase tracking-wider text-primary">Título *</label>
                            <x-text-input id="titulo" name="titulo" type="text" value="{{ old('titulo', $book->titulo) }}" class="mt-1 block w-full" required autofocus
                                aria-describedby="titulo-error" aria-invalid="{{ $errors->has('titulo') ? 'true' : 'false' }}" />
                            <div id="titulo-error">
                                <x-input-error :messages="$errors->get('titulo')" class="mt-2" />
                            </div>
                        </div>

                        <div>
                            <label for="isbn" class="block text-xs font-bold uppercase tracking-wider text-primary">ISBN *</label>
                            <x-text-input id="isbn" name="isbn" type="text" value="{{ old('isbn', $book->isbn) }}" class="mt-1 block w-full" required
                                aria-describedby="isbn-error" aria-invalid="{{ $errors->has('isbn') ? 'true' : 'false' }}" />
                            <div id="isbn-error">
                                <x-input-error :messages="$errors->get('isbn')" class="mt-2" />
                            </div>
                        </div>

                        <div>
                            <label for="book_collection_id" class="block text-xs font-bold uppercase tracking-wider text-primary">Colección</label>
                            <select id="book_collection_id" name="book_collection_id"
                                class="mt-1 block w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee"
                                aria-describedby="book_collection_id-error" aria-invalid="{{ $errors->has('book_collection_id') ? 'true' : 'false' }}">
                                <option value="">Sin colección</option>
                                @foreach ($collections as $collection)
                                    <option value="{{ $collection->id }}" {{ old('book_collection_id', $book->book_collection_id) == $collection->id ? 'selected' : '' }}>
                                        {{ $collection->name }} ({{ $collection->code }})
                                    </option>
                                @endforeach
                            </select>
                            <div id="book_collection_id-error">
                                <x-input-error :messages="$errors->get('book_collection_id')" class="mt-2" />
                            </div>
                        </div>

                        <div class="md:col-span-2">
                            <label for="descripcion" class="block text-xs font-bold uppercase tracking-wider text-primary">Descripción</label>
                            <textarea id="descripcion" name="descripcion" rows="3"
                                class="mt-1 block w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee"
                                aria-describedby="descripcion-error" aria-invalid="{{ $errors->has('descripcion') ? 'true' : 'false' }}">{{ old('descripcion', $book->descripcion) }}</textarea>
                            <div id="descripcion-error">
                                <x-input-error :messages="$errors->get('descripcion')" class="mt-2" />
                            </div>
                        </div>

                        <div>
                            <label for="authors" class="block text-xs font-bold uppercase tracking-wider text-primary">Autores</label>
                            <select id="authors" name="authors[]" multiple
                                class="mt-1 block w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee"
                                aria-describedby="authors-error" aria-invalid="{{ $errors->has('authors') || $errors->has('authors.*') ? 'true' : 'false' }}">
                                @foreach ($authors as $author)
                                    <option value="{{ $author->id }}" {{ in_array($author->id, old('authors', $book->authors->pluck('id')->toArray())) ? 'selected' : '' }}>
                                        {{ $author->name }}
                                    </option>
                                @endforeach
                            </select>
                            <div id="authors-error">
                                <x-input-error :messages="$errors->get('authors')" class="mt-2" />
                                <x-input-error :messages="collect($errors->get('authors.*'))->flatten()->all()" class="mt-2" />
                            </div>
                        </div>

                        <div>
                            <label for="categories" class="block text-xs font-bold uppercase tracking-wider text-primary">Categorías</label>
                            <select id="categories" name="categories[]" multiple
                                class="mt-1 block w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee"
                                aria-describedby="categories-error" aria-invalid="{{ $errors->has('categories') || $errors->has('categories.*') ? 'true' : 'false' }}">
                                @foreach ($categories as $category)
                                    <option value="{{ $category->id }}" {{ in_array($category->id, old('categories', $book->categories->pluck('id')->toArray())) ? 'selected' : '' }}>
                                        {{ $category->name }}
                                    </option>
                                @endforeach
                            </select>
                            <div id="categories-error">
                                <x-input-error :messages="$errors->get('categories')" class="mt-2" />
                                <x-input-error :messages="collect($errors->get('categories.*'))->flatten()->all()" class="mt-2" />
                            </div>
                        </div>

                        <div>
                            <label for="stock" class="block text-xs font-bold uppercase tracking-wider text-primary">Stock *</label>
                            <x-text-input id="stock" name="stock" type="number" min="0" value="{{ old('stock', $book->stock) }}" class="mt-1 block w-full" required
                                aria-describedby="stock-error" aria-invalid="{{ $errors->has('stock') ? 'true' : 'false' }}" />
                            <div id="stock-error">
                                <x-input-error :messages="$errors->get('stock')" class="mt-2" />
                            </div>
                        </div>

                        <div>
                            <label for="estado" class="block text-xs font-bold uppercase tracking-wider text-primary">Estado *</label>
                            <select id="estado" name="estado" required
                                class="mt-1 block w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee"
                                aria-describedby="estado-error" aria-invalid="{{ $errors->has('estado') ? 'true' : 'false' }}">
                                <option value="disponible" {{ old('estado', $book->estado) == 'disponible' ? 'selected' : '' }}>Disponible</option>
                                <option value="prestado" {{ old('estado', $book->estado) == 'prestado' ? 'selected' : '' }}>Prestado</option>
                                <option value="reservado" {{ old('estado', $book->estado) == 'reservado' ? 'selected' : '' }}>Reservado</option>
                                <option value="inactivo" {{ old('estado', $book->estado) == 'inactivo' ? 'selected' : '' }}>Inactivo</option>
                            </select>
                            <div id="estado-error">
                                <x-input-error :messages="$errors->get('estado')" class="mt-2" />
                            </div>
                        </div>

                        <div class="md:col-span-2">
                            <label for="imagen_portada" class="block text-xs font-bold uppercase tracking-wider text-primary">Imagen de portada (URL o ruta)</label>
                            <x-text-input id="imagen_portada" name="imagen_portada" type="text" value="{{ old('imagen_portada', $book->imagen_portada) }}" class="mt-1 block w-full"
                                aria-describedby="imagen_portada-error" aria-invalid="{{ $errors->has('imagen_portada') ? 'true' : 'false' }}" />
                            <div id="imagen_portada-error">
                                <x-input-error :messages="$errors->get('imagen_portada')" class="mt-2" />
                            </div>
                        </div>
                    </div>

                    {{-- Botones --}}
                    <div class="flex items-center justify-end gap-4 border-t border-line pt-4">
                        <a href="{{ route('books.index') }}"
                            class="inline-flex items-center rounded-md border border-line-strong bg-parchment px-4 py-2 text-xs font-bold uppercase tracking-wider text-coffee shadow-sm transition-colors duration-150 hover:border-coffee hover:bg-guest-parchment hover:text-ink focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-parchment">
                            Cancelar
                        </a>

                        <button type="submit"
                            class="inline-flex items-center rounded-md bg-primary px-5 py-2.5 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-parchment active:bg-primary-active">
                            Actualizar libro
                        </button>
                    </div>
                </form>
            </x-panel>

        </div>
    </div>
</x-app-layout>
