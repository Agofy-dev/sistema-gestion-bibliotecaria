@php
    $currentAuthors = old('authors', $book?->authors?->pluck('id')->all() ?? []);
    $currentCategories = old('categories', $book?->categories?->pluck('id')->all() ?? []);
    $currentCollections = old('collections', $book?->collections?->pluck('id')->all() ?? []);
@endphp

<div class="grid grid-cols-1 gap-6 md:grid-cols-2">
    <div class="md:col-span-2">
        <label for="title" class="block text-xs font-bold uppercase tracking-wider text-primary">Título *</label>
        <x-text-input id="title" name="title" type="text" value="{{ old('title', $book?->title) }}" class="mt-1 block w-full" required autofocus
            aria-describedby="title-error" aria-invalid="{{ $errors->has('title') ? 'true' : 'false' }}" />
        <div id="title-error">
            <x-input-error :messages="$errors->get('title')" class="mt-2" />
        </div>
    </div>

    <div>
        <label for="isbn" class="block text-xs font-bold uppercase tracking-wider text-primary">ISBN</label>
        <x-text-input id="isbn" name="isbn" type="text" value="{{ old('isbn', $book?->isbn) }}" maxlength="13" class="mt-1 block w-full"
            aria-describedby="isbn-error" aria-invalid="{{ $errors->has('isbn') ? 'true' : 'false' }}" />
        <div id="isbn-error">
            <x-input-error :messages="$errors->get('isbn')" class="mt-2" />
        </div>
    </div>

    <div>
        <label for="edition" class="block text-xs font-bold uppercase tracking-wider text-primary">Edición</label>
        <x-text-input id="edition" name="edition" type="text" value="{{ old('edition', $book?->edition) }}" maxlength="60" class="mt-1 block w-full"
            aria-describedby="edition-error" aria-invalid="{{ $errors->has('edition') ? 'true' : 'false' }}" />
        <div id="edition-error">
            <x-input-error :messages="$errors->get('edition')" class="mt-2" />
        </div>
    </div>

    <div>
        <label for="publication_city" class="block text-xs font-bold uppercase tracking-wider text-primary">Ciudad de publicación</label>
        <x-text-input id="publication_city" name="publication_city" type="text" value="{{ old('publication_city', $book?->publication_city) }}" maxlength="100" class="mt-1 block w-full"
            aria-describedby="publication_city-error" aria-invalid="{{ $errors->has('publication_city') ? 'true' : 'false' }}" />
        <div id="publication_city-error">
            <x-input-error :messages="$errors->get('publication_city')" class="mt-2" />
        </div>
    </div>

    <div>
        <label for="publisher" class="block text-xs font-bold uppercase tracking-wider text-primary">Editorial</label>
        <x-text-input id="publisher" name="publisher" type="text" value="{{ old('publisher', $book?->publisher) }}" maxlength="150" class="mt-1 block w-full"
            aria-describedby="publisher-error" aria-invalid="{{ $errors->has('publisher') ? 'true' : 'false' }}" />
        <div id="publisher-error">
            <x-input-error :messages="$errors->get('publisher')" class="mt-2" />
        </div>
    </div>

    <div>
        <label for="publication_year" class="block text-xs font-bold uppercase tracking-wider text-primary">Año de publicación</label>
        <x-text-input id="publication_year" name="publication_year" type="number" min="1000" max="{{ now()->year + 1 }}" value="{{ old('publication_year', $book?->publication_year) }}" class="mt-1 block w-full"
            aria-describedby="publication_year-error" aria-invalid="{{ $errors->has('publication_year') ? 'true' : 'false' }}" />
        <div id="publication_year-error">
            <x-input-error :messages="$errors->get('publication_year')" class="mt-2" />
        </div>
    </div>

    <div>
        <label for="page_count" class="block text-xs font-bold uppercase tracking-wider text-primary">Número de páginas</label>
        <x-text-input id="page_count" name="page_count" type="number" min="1" value="{{ old('page_count', $book?->page_count) }}" class="mt-1 block w-full"
            aria-describedby="page_count-error" aria-invalid="{{ $errors->has('page_count') ? 'true' : 'false' }}" />
        <div id="page_count-error">
            <x-input-error :messages="$errors->get('page_count')" class="mt-2" />
        </div>
    </div>

    <div>
        <label for="volume" class="block text-xs font-bold uppercase tracking-wider text-primary">Tomo / volumen</label>
        <x-text-input id="volume" name="volume" type="text" value="{{ old('volume', $book?->volume) }}" maxlength="30" class="mt-1 block w-full"
            aria-describedby="volume-error" aria-invalid="{{ $errors->has('volume') ? 'true' : 'false' }}" />
        <div id="volume-error">
            <x-input-error :messages="$errors->get('volume')" class="mt-2" />
        </div>
    </div>

    <div>
        <label for="dewey_cutter" class="block text-xs font-bold uppercase tracking-wider text-primary">Dewey / Cutter</label>
        <x-text-input id="dewey_cutter" name="dewey_cutter" type="text" value="{{ old('dewey_cutter', $book?->dewey_cutter) }}" maxlength="40" class="mt-1 block w-full"
            aria-describedby="dewey_cutter-error" aria-invalid="{{ $errors->has('dewey_cutter') ? 'true' : 'false' }}" />
        <div id="dewey_cutter-error">
            <x-input-error :messages="$errors->get('dewey_cutter')" class="mt-2" />
        </div>
    </div>

    <div class="md:col-span-2">
        <label for="observations" class="block text-xs font-bold uppercase tracking-wider text-primary">Observaciones</label>
        <textarea id="observations" name="observations" rows="3"
            class="mt-1 block w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee"
            aria-describedby="observations-error" aria-invalid="{{ $errors->has('observations') ? 'true' : 'false' }}">{{ old('observations', $book?->observations) }}</textarea>
        <div id="observations-error">
            <x-input-error :messages="$errors->get('observations')" class="mt-2" />
        </div>
    </div>

    <div>
        <label for="authors" class="block text-xs font-bold uppercase tracking-wider text-primary">Autores</label>
        <select id="authors" name="authors[]" multiple size="5"
            class="mt-1 block w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee"
            aria-describedby="authors-error" aria-invalid="{{ $errors->has('authors') || $errors->has('authors.*') ? 'true' : 'false' }}">
            @foreach ($authors as $author)
                <option value="{{ $author->id }}" {{ in_array($author->id, $currentAuthors) ? 'selected' : '' }}>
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
        <select id="categories" name="categories[]" multiple size="5"
            class="mt-1 block w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee"
            aria-describedby="categories-error" aria-invalid="{{ $errors->has('categories') || $errors->has('categories.*') ? 'true' : 'false' }}">
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" {{ in_array($category->id, $currentCategories) ? 'selected' : '' }}>
                    {{ $category->name }}
                </option>
            @endforeach
        </select>
        <div id="categories-error">
            <x-input-error :messages="$errors->get('categories')" class="mt-2" />
            <x-input-error :messages="collect($errors->get('categories.*'))->flatten()->all()" class="mt-2" />
        </div>
    </div>

    <div class="md:col-span-2">
        <label for="collections" class="block text-xs font-bold uppercase tracking-wider text-primary">Colecciones</label>
        <select id="collections" name="collections[]" multiple size="4"
            class="mt-1 block w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee"
            aria-describedby="collections-error" aria-invalid="{{ $errors->has('collections') || $errors->has('collections.*') ? 'true' : 'false' }}">
            @foreach ($collections as $collection)
                <option value="{{ $collection->id }}" {{ in_array($collection->id, $currentCollections) ? 'selected' : '' }}>
                    {{ $collection->name }}
                </option>
            @endforeach
        </select>
        <p class="mt-1 text-xs text-muted">Mantenga pulsada la tecla Ctrl (o Cmd en Mac) para seleccionar varias colecciones.</p>
        <div id="collections-error">
            <x-input-error :messages="$errors->get('collections')" class="mt-2" />
            <x-input-error :messages="collect($errors->get('collections.*'))->flatten()->all()" class="mt-2" />
        </div>
    </div>

    <div class="md:col-span-2">
        <label for="imagen_portada" class="block text-xs font-bold uppercase tracking-wider text-primary">Imagen de portada (URL o ruta)</label>
        <x-text-input id="imagen_portada" name="imagen_portada" type="text" value="{{ old('imagen_portada', $book?->imagen_portada) }}" class="mt-1 block w-full"
            aria-describedby="imagen_portada-error" aria-invalid="{{ $errors->has('imagen_portada') ? 'true' : 'false' }}" />
        <div id="imagen_portada-error">
            <x-input-error :messages="$errors->get('imagen_portada')" class="mt-2" />
        </div>
    </div>
</div>
