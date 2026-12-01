@php
    $currentAuthors = old('authors', $book?->authors?->pluck('id')->all() ?? []);
    $currentCategories = old('categories', $book?->categories?->pluck('id')->all() ?? []);
    $currentCollections = old('collections', $book?->collections?->pluck('id')->all() ?? []);
@endphp

<div class="grid grid-cols-1 gap-6 md:grid-cols-2">
    <div class="md:col-span-2">
        <label for="titulo" class="block text-xs font-bold uppercase tracking-wider text-primary">Título *</label>
        <x-text-input id="titulo" name="titulo" type="text" value="{{ old('titulo', $book?->titulo) }}" class="mt-1 block w-full" required autofocus
            aria-describedby="titulo-error" aria-invalid="{{ $errors->has('titulo') ? 'true' : 'false' }}" />
        <div id="titulo-error">
            <x-input-error :messages="$errors->get('titulo')" class="mt-2" />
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
        <label for="edicion" class="block text-xs font-bold uppercase tracking-wider text-primary">Edición</label>
        <x-text-input id="edicion" name="edicion" type="text" value="{{ old('edicion', $book?->edicion) }}" maxlength="60" class="mt-1 block w-full"
            aria-describedby="edicion-error" aria-invalid="{{ $errors->has('edicion') ? 'true' : 'false' }}" />
        <div id="edicion-error">
            <x-input-error :messages="$errors->get('edicion')" class="mt-2" />
        </div>
    </div>

    <div>
        <label for="ciudad_publicacion" class="block text-xs font-bold uppercase tracking-wider text-primary">Ciudad de publicación</label>
        <x-text-input id="ciudad_publicacion" name="ciudad_publicacion" type="text" value="{{ old('ciudad_publicacion', $book?->ciudad_publicacion) }}" maxlength="100" class="mt-1 block w-full"
            aria-describedby="ciudad_publicacion-error" aria-invalid="{{ $errors->has('ciudad_publicacion') ? 'true' : 'false' }}" />
        <div id="ciudad_publicacion-error">
            <x-input-error :messages="$errors->get('ciudad_publicacion')" class="mt-2" />
        </div>
    </div>

    <div>
        <label for="editorial" class="block text-xs font-bold uppercase tracking-wider text-primary">Editorial</label>
        <x-text-input id="editorial" name="editorial" type="text" value="{{ old('editorial', $book?->editorial) }}" maxlength="150" class="mt-1 block w-full"
            aria-describedby="editorial-error" aria-invalid="{{ $errors->has('editorial') ? 'true' : 'false' }}" />
        <div id="editorial-error">
            <x-input-error :messages="$errors->get('editorial')" class="mt-2" />
        </div>
    </div>

    <div>
        <label for="anio_publicacion" class="block text-xs font-bold uppercase tracking-wider text-primary">Año de publicación</label>
        <x-text-input id="anio_publicacion" name="anio_publicacion" type="number" min="1000" max="{{ now()->year + 1 }}" value="{{ old('anio_publicacion', $book?->anio_publicacion) }}" class="mt-1 block w-full"
            aria-describedby="anio_publicacion-error" aria-invalid="{{ $errors->has('anio_publicacion') ? 'true' : 'false' }}" />
        <div id="anio_publicacion-error">
            <x-input-error :messages="$errors->get('anio_publicacion')" class="mt-2" />
        </div>
    </div>

    <div>
        <label for="numero_paginas" class="block text-xs font-bold uppercase tracking-wider text-primary">Número de páginas</label>
        <x-text-input id="numero_paginas" name="numero_paginas" type="number" min="1" value="{{ old('numero_paginas', $book?->numero_paginas) }}" class="mt-1 block w-full"
            aria-describedby="numero_paginas-error" aria-invalid="{{ $errors->has('numero_paginas') ? 'true' : 'false' }}" />
        <div id="numero_paginas-error">
            <x-input-error :messages="$errors->get('numero_paginas')" class="mt-2" />
        </div>
    </div>

    <div>
        <label for="volumen" class="block text-xs font-bold uppercase tracking-wider text-primary">Tomo / volumen</label>
        <x-text-input id="volumen" name="volumen" type="text" value="{{ old('volumen', $book?->volumen) }}" maxlength="30" class="mt-1 block w-full"
            aria-describedby="volumen-error" aria-invalid="{{ $errors->has('volumen') ? 'true' : 'false' }}" />
        <div id="volumen-error">
            <x-input-error :messages="$errors->get('volumen')" class="mt-2" />
        </div>
    </div>

    <div>
        <label for="codigo_dewey_cutter" class="block text-xs font-bold uppercase tracking-wider text-primary">Dewey / Cutter</label>
        <x-text-input id="codigo_dewey_cutter" name="codigo_dewey_cutter" type="text" value="{{ old('codigo_dewey_cutter', $book?->codigo_dewey_cutter) }}" maxlength="40" class="mt-1 block w-full"
            aria-describedby="codigo_dewey_cutter-error" aria-invalid="{{ $errors->has('codigo_dewey_cutter') ? 'true' : 'false' }}" />
        <div id="codigo_dewey_cutter-error">
            <x-input-error :messages="$errors->get('codigo_dewey_cutter')" class="mt-2" />
        </div>
    </div>

    <div class="md:col-span-2">
        <label for="observaciones" class="block text-xs font-bold uppercase tracking-wider text-primary">Observaciones</label>
        <textarea id="observaciones" name="observaciones" rows="3"
            class="mt-1 block w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee"
            aria-describedby="observaciones-error" aria-invalid="{{ $errors->has('observaciones') ? 'true' : 'false' }}">{{ old('observaciones', $book?->observaciones) }}</textarea>
        <div id="observaciones-error">
            <x-input-error :messages="$errors->get('observaciones')" class="mt-2" />
        </div>
    </div>

    <div>
        <label for="authors" class="block text-xs font-bold uppercase tracking-wider text-primary">Autores</label>
        <select id="authors" name="authors[]" multiple size="5"
            class="mt-1 block w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee"
            aria-describedby="authors-error" aria-invalid="{{ $errors->has('authors') || $errors->has('authors.*') ? 'true' : 'false' }}">
            @foreach ($authors as $author)
                <option value="{{ $author->id }}" {{ in_array($author->id, $currentAuthors) ? 'selected' : '' }}>
                    {{ $author->nombre }}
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
                    {{ $category->nombre }}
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
                    {{ $collection->nombre }}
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
