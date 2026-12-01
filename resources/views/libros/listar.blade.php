<x-app-layout>
    @php
        $searchValue = $search ?? request('search');
        $selectedAuthor = $authorId ?? request('autor_id');
        $selectedCategory = $categoryId ?? request('categoria_libro_id');
        $selectedCollection = $collectionId ?? request('coleccion_libro_id');

        $hasFilters = ($searchValue !== '' && $searchValue !== null)
            || $selectedAuthor
            || $selectedCategory
            || $selectedCollection;
    @endphp

    <div class="min-h-screen bg-paper py-10">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">

            @if (session('success'))
                <x-alerta type="success" :message="session('success')" />
            @endif

            @if (session('error'))
                <x-alerta type="error" :message="session('error')" />
            @endif

            <x-encabezado-pagina
                eyebrow="Acervo y catálogo"
                title="Gestión de libros"
                description="Administre la ficha bibliográfica de las obras registradas en la biblioteca.">
                @if (Auth::user()->tienePermiso('gestionar_libros'))
                    @slot('actions')
                        <a href="{{ route('books.create') }}"
                            class="inline-flex items-center gap-2 rounded-md bg-primary px-5 py-2.5 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-parchment active:bg-primary-active">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                            </svg>
                            Nuevo libro
                        </a>
                    @endslot
                @endif
            </x-encabezado-pagina>

            <x-panel :padded="false" class="p-4">
                <form action="{{ route('books.index') }}" method="GET" class="flex flex-col gap-3">
                    <div class="flex flex-col gap-3 sm:flex-row">
                        <label for="books-search" class="sr-only">Buscar libros</label>
                        <input type="text" id="books-search" name="search" value="{{ $searchValue }}"
                            placeholder="Buscar por título o ISBN..."
                            class="flex-1 rounded-md border-line-strong bg-input text-sm text-ink shadow-sm placeholder:text-muted focus:border-coffee focus:ring-2 focus:ring-coffee" />
                        <div class="flex gap-2">
                            <button type="submit"
                                class="inline-flex items-center rounded-md bg-primary px-4 py-2 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-parchment active:bg-primary-active">
                                Buscar
                            </button>
                            @if ($hasFilters)
                                <a href="{{ route('books.index') }}"
                                    class="inline-flex items-center rounded-md border border-line-strong bg-parchment px-4 py-2 text-xs font-bold uppercase tracking-widest text-coffee shadow-sm transition-colors duration-150 hover:border-coffee hover:bg-surface-muted hover:text-ink focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-parchment">
                                    Limpiar
                                </a>
                            @endif
                        </div>
                    </div>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                        <div>
                            <label for="books-author" class="sr-only">Filtrar por autor</label>
                            <select id="books-author" name="autor_id"
                                class="w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee">
                                <option value="">Todos los autores</option>
                                @foreach ($authors as $author)
                                    <option value="{{ $author->id }}" @selected($selectedAuthor == $author->id)>
                                        {{ $author->nombre }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="books-category" class="sr-only">Filtrar por categoría</label>
                            <select id="books-category" name="categoria_libro_id"
                                class="w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee">
                                <option value="">Todas las categorías</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->id }}" @selected($selectedCategory == $category->id)>
                                        {{ $category->nombre }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="books-collection" class="sr-only">Filtrar por colección</label>
                            <select id="books-collection" name="coleccion_libro_id"
                                class="w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee">
                                <option value="">Todas las colecciones</option>
                                @foreach ($collections as $collection)
                                    <option value="{{ $collection->id }}" @selected($selectedCollection == $collection->id)>
                                        {{ $collection->nombre }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </form>
            </x-panel>

            <x-panel :padded="false">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm text-ink">
                        <caption class="sr-only">Listado de obras registradas en el catálogo</caption>
                        <thead class="border-b border-line-strong bg-surface-muted text-xs font-bold uppercase text-primary">
                            <tr>
                                <th scope="col" class="px-6 py-4">ID</th>
                                <th scope="col" class="px-6 py-4">Título</th>
                                <th scope="col" class="px-6 py-4">ISBN</th>
                                <th scope="col" class="px-6 py-4">Autores</th>
                                <th scope="col" class="px-6 py-4">Ejemplares</th>
                                <th scope="col" class="px-6 py-4 text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @forelse ($books as $book)
                                <tr class="transition duration-150 hover:bg-paper">
                                    <td class="px-6 py-4 font-bold text-coffee">
                                        #{{ $book->id }}
                                    </td>
                                    <td class="px-6 py-4 font-semibold text-primary-active">
                                        {{ $book->titulo }}
                                    </td>
                                    <td class="px-6 py-4 text-sm text-coffee">
                                        {{ $book->isbn ?? '—' }}
                                    </td>
                                    <td class="px-6 py-4 text-sm text-ink">
                                        {{ $book->authors->isNotEmpty() ? $book->authors->pluck('nombre')->join(', ') : '—' }}
                                    </td>
                                    <td class="px-6 py-4 text-sm text-ink">
                                        {{ $book->copies_count }}
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="flex flex-wrap items-center justify-center gap-2">
                                            @if(Auth::user()->tienePermiso('gestionar_libros'))
                                                <x-enlace-accion :href="route('books.show', $book)">
                                                    Ver
                                                </x-enlace-accion>

                                                <x-enlace-accion :href="route('books.edit', $book)" variant="edit">
                                                    Editar
                                                </x-enlace-accion>

                                                <x-enlace-accion :href="route('books.destroy', $book)" variant="delete"
                                                    method="DELETE" confirm="¿Está seguro de eliminar este libro?">
                                                    Eliminar
                                                </x-enlace-accion>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-6 py-4">
                                        @if ($hasFilters)
                                            <x-estado-vacio
                                                title="Sin resultados"
                                                description="No se encontraron obras para los filtros aplicados. Ajuste la búsqueda o límpiela para ver todo el catálogo." />
                                        @else
                                            <x-estado-vacio
                                                title="Aún no hay libros registrados"
                                                description="No se encontraron obras registradas en la base de datos.">
                                                @if (Auth::user()->tienePermiso('gestionar_libros'))
                                                    @slot('action')
                                                        <a href="{{ route('books.create') }}"
                                                            class="inline-flex items-center rounded-md bg-primary px-5 py-2.5 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-parchment active:bg-primary-active">
                                                            Registrar el primer libro
                                                        </a>
                                                    @endslot
                                                @endif
                                            </x-estado-vacio>
                                        @endif
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-panel>

            @if ($books->hasPages())
                <x-panel :padded="false" class="px-6 py-4">
                    {{ $books->links() }}
                </x-panel>
            @endif

        </div>
    </div>
</x-app-layout>
