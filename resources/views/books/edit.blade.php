<x-app-layout>
    <div class="py-10 bg-[#f7f5f0] min-h-screen">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">

            <div class="bg-[#faf6ee] p-8 rounded-lg shadow-sm border border-[#e2dcce]">
                <div class="mb-6 border-b border-[#e2dcce] pb-4">
                    <h2 class="text-2xl font-bold text-[#373222] font-serif">
                        Editar Libro: {{ $book->titulo }}
                    </h2>
                    <p class="text-sm text-[#6b634b] mt-1">
                        Modifique los datos del libro registrado.
                    </p>
                </div>

                <form method="POST" action="{{ route('books.update', $book) }}" class="space-y-6">
                    @csrf
                    @method('PUT')

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="md:col-span-2">
                            <label for="titulo" class="block text-xs font-bold uppercase tracking-wider text-[#4a432e]">Título *</label>
                            <x-text-input id="titulo" name="titulo" type="text" value="{{ old('titulo', $book->titulo) }}" class="mt-1 block w-full" required autofocus />
                            <x-input-error :messages="$errors->get('titulo')" class="mt-2" />
                        </div>

                        <div>
                            <label for="isbn" class="block text-xs font-bold uppercase tracking-wider text-[#4a432e]">ISBN *</label>
                            <x-text-input id="isbn" name="isbn" type="text" value="{{ old('isbn', $book->isbn) }}" class="mt-1 block w-full" required />
                            <x-input-error :messages="$errors->get('isbn')" class="mt-2" />
                        </div>

                        <div>
                            <label for="book_collection_id" class="block text-xs font-bold uppercase tracking-wider text-[#4a432e]">Colección</label>
                            <select id="book_collection_id" name="book_collection_id"
                                class="mt-1 block w-full bg-[#fcfbfa] border-[#d1c9b8] rounded-md shadow-sm focus:border-[#5c3e21] focus:ring-[#5c3e21] text-[#373222] text-sm">
                                <option value="">Sin colección</option>
                                @foreach ($collections as $collection)
                                    <option value="{{ $collection->id }}" {{ old('book_collection_id', $book->book_collection_id) == $collection->id ? 'selected' : '' }}>
                                        {{ $collection->name }} ({{ $collection->code }})
                                    </option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('book_collection_id')" class="mt-2" />
                        </div>

                        <div class="md:col-span-2">
                            <label for="descripcion" class="block text-xs font-bold uppercase tracking-wider text-[#4a432e]">Descripción</label>
                            <textarea id="descripcion" name="descripcion" rows="3"
                                class="mt-1 block w-full bg-[#fcfbfa] border-[#d1c9b8] rounded-md shadow-sm focus:border-[#5c3e21] focus:ring-[#5c3e21] text-[#373222] text-sm">{{ old('descripcion', $book->descripcion) }}</textarea>
                            <x-input-error :messages="$errors->get('descripcion')" class="mt-2" />
                        </div>

                        <div>
                            <label for="authors" class="block text-xs font-bold uppercase tracking-wider text-[#4a432e]">Autores</label>
                            <select id="authors" name="authors[]" multiple
                                class="mt-1 block w-full bg-[#fcfbfa] border-[#d1c9b8] rounded-md shadow-sm focus:border-[#5c3e21] focus:ring-[#5c3e21] text-[#373222] text-sm">
                                @foreach ($authors as $author)
                                    <option value="{{ $author->id }}" {{ in_array($author->id, old('authors', $book->authors->pluck('id')->toArray())) ? 'selected' : '' }}>
                                        {{ $author->name }}
                                    </option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('authors')" class="mt-2" />
                        </div>

                        <div>
                            <label for="categories" class="block text-xs font-bold uppercase tracking-wider text-[#4a432e]">Categorías</label>
                            <select id="categories" name="categories[]" multiple
                                class="mt-1 block w-full bg-[#fcfbfa] border-[#d1c9b8] rounded-md shadow-sm focus:border-[#5c3e21] focus:ring-[#5c3e21] text-[#373222] text-sm">
                                @foreach ($categories as $category)
                                    <option value="{{ $category->id }}" {{ in_array($category->id, old('categories', $book->categories->pluck('id')->toArray())) ? 'selected' : '' }}>
                                        {{ $category->name }}
                                    </option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('categories')" class="mt-2" />
                        </div>

                        <div>
                            <label for="stock" class="block text-xs font-bold uppercase tracking-wider text-[#4a432e]">Stock *</label>
                            <x-text-input id="stock" name="stock" type="number" min="0" value="{{ old('stock', $book->stock) }}" class="mt-1 block w-full" required />
                            <x-input-error :messages="$errors->get('stock')" class="mt-2" />
                        </div>

                        <div>
                            <label for="estado" class="block text-xs font-bold uppercase tracking-wider text-[#4a432e]">Estado *</label>
                            <select id="estado" name="estado" required
                                class="mt-1 block w-full bg-[#fcfbfa] border-[#d1c9b8] rounded-md shadow-sm focus:border-[#5c3e21] focus:ring-[#5c3e21] text-[#373222] text-sm">
                                <option value="disponible" {{ old('estado', $book->estado) == 'disponible' ? 'selected' : '' }}>Disponible</option>
                                <option value="prestado" {{ old('estado', $book->estado) == 'prestado' ? 'selected' : '' }}>Prestado</option>
                                <option value="reservado" {{ old('estado', $book->estado) == 'reservado' ? 'selected' : '' }}>Reservado</option>
                                <option value="inactivo" {{ old('estado', $book->estado) == 'inactivo' ? 'selected' : '' }}>Inactivo</option>
                            </select>
                            <x-input-error :messages="$errors->get('estado')" class="mt-2" />
                        </div>

                        <div class="md:col-span-2">
                            <label for="imagen_portada" class="block text-xs font-bold uppercase tracking-wider text-[#4a432e]">Imagen de portada (URL o ruta)</label>
                            <x-text-input id="imagen_portada" name="imagen_portada" type="text" value="{{ old('imagen_portada', $book->imagen_portada) }}" class="mt-1 block w-full" />
                            <x-input-error :messages="$errors->get('imagen_portada')" class="mt-2" />
                        </div>
                    </div>

                    <!-- Botones -->
                    <div class="flex items-center justify-end space-x-4 pt-4 border-t border-[#e2dcce]">
                        <a href="{{ route('books.index') }}"
                            class="px-4 py-2 bg-[#e6e0d2] hover:bg-[#ded7c5] text-[#4a432e] font-semibold text-xs uppercase tracking-wider rounded-md border border-[#d1c9b8] transition">
                            Cancelar
                        </a>

                        <button type="submit"
                                class="px-5 py-2.5 bg-[#4a432e] hover:bg-[#373222] text-white font-semibold text-xs uppercase tracking-widest rounded-md shadow transition">
                            Actualizar Libro
                        </button>
                    </div>
                </form>
            </div>

        </div>
    </div>
</x-app-layout>
