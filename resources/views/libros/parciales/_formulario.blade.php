@php
    $autoresActuales = old('autores', $libro?->autores?->pluck('id')->all() ?? []);
    $categoriasActuales = old('categorias', $libro?->categorias?->pluck('id')->all() ?? []);
    $coleccionesActuales = old('colecciones', $libro?->colecciones?->pluck('id')->all() ?? []);
@endphp

<div class="grid grid-cols-1 gap-6 md:grid-cols-2">
    <div class="md:col-span-2">
        <label for="titulo" class="block text-xs font-bold uppercase tracking-wider text-primary">Título *</label>
        <x-text-input id="titulo" name="titulo" type="text" value="{{ old('titulo', $libro?->titulo) }}" class="mt-1 block w-full" required autofocus
            aria-describedby="titulo-error" aria-invalid="{{ $errors->has('titulo') ? 'true' : 'false' }}" />
        <div id="titulo-error">
            <x-input-error :messages="$errors->get('titulo')" class="mt-2" />
        </div>
    </div>

    <div>
        <label for="isbn" class="block text-xs font-bold uppercase tracking-wider text-primary">ISBN</label>
        <x-text-input id="isbn" name="isbn" type="text" value="{{ old('isbn', $libro?->isbn) }}" maxlength="13" class="mt-1 block w-full"
            aria-describedby="isbn-error" aria-invalid="{{ $errors->has('isbn') ? 'true' : 'false' }}" />
        <div id="isbn-error">
            <x-input-error :messages="$errors->get('isbn')" class="mt-2" />
        </div>
    </div>

    <div>
        <label for="edicion" class="block text-xs font-bold uppercase tracking-wider text-primary">Edición</label>
        <x-text-input id="edicion" name="edicion" type="text" value="{{ old('edicion', $libro?->edicion) }}" maxlength="60" class="mt-1 block w-full"
            aria-describedby="edicion-error" aria-invalid="{{ $errors->has('edicion') ? 'true' : 'false' }}" />
        <div id="edicion-error">
            <x-input-error :messages="$errors->get('edicion')" class="mt-2" />
        </div>
    </div>

    <div>
        <label for="ciudad_publicacion" class="block text-xs font-bold uppercase tracking-wider text-primary">Ciudad de publicación</label>
        <x-text-input id="ciudad_publicacion" name="ciudad_publicacion" type="text" value="{{ old('ciudad_publicacion', $libro?->ciudad_publicacion) }}" maxlength="100" class="mt-1 block w-full"
            aria-describedby="ciudad_publicacion-error" aria-invalid="{{ $errors->has('ciudad_publicacion') ? 'true' : 'false' }}" />
        <div id="ciudad_publicacion-error">
            <x-input-error :messages="$errors->get('ciudad_publicacion')" class="mt-2" />
        </div>
    </div>

    <div>
        <label for="editorial" class="block text-xs font-bold uppercase tracking-wider text-primary">Editorial</label>
        <x-text-input id="editorial" name="editorial" type="text" value="{{ old('editorial', $libro?->editorial) }}" maxlength="150" class="mt-1 block w-full"
            aria-describedby="editorial-error" aria-invalid="{{ $errors->has('editorial') ? 'true' : 'false' }}" />
        <div id="editorial-error">
            <x-input-error :messages="$errors->get('editorial')" class="mt-2" />
        </div>
    </div>

    <div>
        <label for="anio_publicacion" class="block text-xs font-bold uppercase tracking-wider text-primary">Año de publicación</label>
        <x-text-input id="anio_publicacion" name="anio_publicacion" type="number" min="1000" max="{{ now()->year + 1 }}" value="{{ old('anio_publicacion', $libro?->anio_publicacion) }}" class="mt-1 block w-full"
            aria-describedby="anio_publicacion-error" aria-invalid="{{ $errors->has('anio_publicacion') ? 'true' : 'false' }}" />
        <div id="anio_publicacion-error">
            <x-input-error :messages="$errors->get('anio_publicacion')" class="mt-2" />
        </div>
    </div>

    <div>
        <label for="numero_paginas" class="block text-xs font-bold uppercase tracking-wider text-primary">Número de páginas</label>
        <x-text-input id="numero_paginas" name="numero_paginas" type="number" min="1" value="{{ old('numero_paginas', $libro?->numero_paginas) }}" class="mt-1 block w-full"
            aria-describedby="numero_paginas-error" aria-invalid="{{ $errors->has('numero_paginas') ? 'true' : 'false' }}" />
        <div id="numero_paginas-error">
            <x-input-error :messages="$errors->get('numero_paginas')" class="mt-2" />
        </div>
    </div>

    <div>
        <label for="volumen" class="block text-xs font-bold uppercase tracking-wider text-primary">Tomo / volumen</label>
        <x-text-input id="volumen" name="volumen" type="text" value="{{ old('volumen', $libro?->volumen) }}" maxlength="30" class="mt-1 block w-full"
            aria-describedby="volumen-error" aria-invalid="{{ $errors->has('volumen') ? 'true' : 'false' }}" />
        <div id="volumen-error">
            <x-input-error :messages="$errors->get('volumen')" class="mt-2" />
        </div>
    </div>

    <div>
        <label for="codigo_dewey_cutter" class="block text-xs font-bold uppercase tracking-wider text-primary">Dewey / Cutter</label>
        <x-text-input id="codigo_dewey_cutter" name="codigo_dewey_cutter" type="text" value="{{ old('codigo_dewey_cutter', $libro?->codigo_dewey_cutter) }}" maxlength="40" class="mt-1 block w-full"
            aria-describedby="codigo_dewey_cutter-error" aria-invalid="{{ $errors->has('codigo_dewey_cutter') ? 'true' : 'false' }}" />
        <div id="codigo_dewey_cutter-error">
            <x-input-error :messages="$errors->get('codigo_dewey_cutter')" class="mt-2" />
        </div>
    </div>

    <div class="md:col-span-2">
        <label for="observaciones" class="block text-xs font-bold uppercase tracking-wider text-primary">Observaciones</label>
        <textarea id="observaciones" name="observaciones" rows="3"
            class="mt-1 block w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee"
            aria-describedby="observaciones-error" aria-invalid="{{ $errors->has('observaciones') ? 'true' : 'false' }}">{{ old('observaciones', $libro?->observaciones) }}</textarea>
        <div id="observaciones-error">
            <x-input-error :messages="$errors->get('observaciones')" class="mt-2" />
        </div>
    </div>

    <div>
        <label for="autores" class="block text-xs font-bold uppercase tracking-wider text-primary">Autores</label>
        <select id="autores" name="autores[]" multiple size="5"
            class="mt-1 block w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee"
            aria-describedby="autores-error" aria-invalid="{{ $errors->has('autores') || $errors->has('autores.*') ? 'true' : 'false' }}">
            @foreach ($autores as $autor)
                <option value="{{ $autor->id }}" {{ in_array($autor->id, $autoresActuales) ? 'selected' : '' }}>
                    {{ $autor->nombre }}
                </option>
            @endforeach
        </select>
        <div id="autores-error">
            <x-input-error :messages="$errors->get('autores')" class="mt-2" />
            <x-input-error :messages="collect($errors->get('autores.*'))->flatten()->all()" class="mt-2" />
        </div>
    </div>

    <div>
        <label for="categorias" class="block text-xs font-bold uppercase tracking-wider text-primary">Categorías</label>
        <select id="categorias" name="categorias[]" multiple size="5"
            class="mt-1 block w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee"
            aria-describedby="categorias-error" aria-invalid="{{ $errors->has('categorias') || $errors->has('categorias.*') ? 'true' : 'false' }}">
            @foreach ($categorias as $categoria)
                <option value="{{ $categoria->id }}" {{ in_array($categoria->id, $categoriasActuales) ? 'selected' : '' }}>
                    {{ $categoria->nombre }}
                </option>
            @endforeach
        </select>
        <div id="categorias-error">
            <x-input-error :messages="$errors->get('categorias')" class="mt-2" />
            <x-input-error :messages="collect($errors->get('categorias.*'))->flatten()->all()" class="mt-2" />
        </div>
    </div>

    <div class="md:col-span-2">
        <label for="colecciones" class="block text-xs font-bold uppercase tracking-wider text-primary">Colecciones</label>
        <select id="colecciones" name="colecciones[]" multiple size="4"
            class="mt-1 block w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee"
            aria-describedby="colecciones-error" aria-invalid="{{ $errors->has('colecciones') || $errors->has('colecciones.*') ? 'true' : 'false' }}">
            @foreach ($colecciones as $coleccion)
                <option value="{{ $coleccion->id }}" {{ in_array($coleccion->id, $coleccionesActuales) ? 'selected' : '' }}>
                    {{ $coleccion->nombre }}
                </option>
            @endforeach
        </select>
        <p class="mt-1 text-xs text-muted">Mantenga pulsada la tecla Ctrl (o Cmd en Mac) para seleccionar varias colecciones.</p>
        <div id="colecciones-error">
            <x-input-error :messages="$errors->get('colecciones')" class="mt-2" />
            <x-input-error :messages="collect($errors->get('colecciones.*'))->flatten()->all()" class="mt-2" />
        </div>
    </div>

    <div class="md:col-span-2">
        <label for="imagen_portada" class="block text-xs font-bold uppercase tracking-wider text-primary">Imagen de portada (URL o ruta)</label>
        <x-text-input id="imagen_portada" name="imagen_portada" type="text" value="{{ old('imagen_portada', $libro?->imagen_portada) }}" class="mt-1 block w-full"
            aria-describedby="imagen_portada-error" aria-invalid="{{ $errors->has('imagen_portada') ? 'true' : 'false' }}" />
        <div id="imagen_portada-error">
            <x-input-error :messages="$errors->get('imagen_portada')" class="mt-2" />
        </div>
    </div>
</div>
