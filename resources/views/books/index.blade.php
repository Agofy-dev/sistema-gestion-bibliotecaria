<x-app-layout>
    @php
        $searchValue = $search ?? request('search');
        $selectedAuthor = $authorId ?? request('author_id');
        $selectedCategory = $categoryId ?? request('category_id');
        $selectedEstado = $estado ?? request('estado');

        $hasFilters = ($searchValue !== '' && $searchValue !== null)
            || $selectedAuthor
            || $selectedCategory
            || $selectedEstado;

        $estadoVariants = [
            'disponible' => 'success',
            'prestado' => 'warning',
            'reservado' => 'info',
            'inactivo' => 'neutral',
        ];
    @endphp

    <div class="min-h-screen bg-paper py-10">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">

            @if (session('success'))
                <x-alert type="success" :message="session('success')" />
            @endif

            @if (session('error'))
                <x-alert type="error" :message="session('error')" />
            @endif

            {{-- Encabezado de la página --}}
            <x-page-header
                eyebrow="Acervo y catálogo"
                title="Gestión de libros"
                description="Administre el catálogo de libros registrados en la biblioteca.">
                @if (Auth::user()->hasPermission('books', 'create'))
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
            </x-page-header>

            {{-- Buscador y filtros --}}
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
                                    class="inline-flex items-center rounded-md border border-line-strong bg-parchment px-4 py-2 text-xs font-bold uppercase tracking-widest text-coffee shadow-sm transition-colors duration-150 hover:border-coffee hover:bg-guest-parchment hover:text-ink focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-parchment">
                                    Limpiar
                                </a>
                            @endif
                        </div>
                    </div>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                        <div>
                            <label for="books-author" class="sr-only">Filtrar por autor</label>
                            <select id="books-author" name="author_id"
                                class="w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee">
                                <option value="">Todos los autores</option>
                                @foreach ($authors as $author)
                                    <option value="{{ $author->id }}" @selected($selectedAuthor == $author->id)>
                                        {{ $author->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="books-category" class="sr-only">Filtrar por categoría</label>
                            <select id="books-category" name="category_id"
                                class="w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee">
                                <option value="">Todas las categorías</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->id }}" @selected($selectedCategory == $category->id)>
                                        {{ $category->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="books-estado" class="sr-only">Filtrar por estado</label>
                            <select id="books-estado" name="estado"
                                class="w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee">
                                <option value="">Todos los estados</option>
                                <option value="disponible" @selected($selectedEstado == 'disponible')>Disponible</option>
                                <option value="prestado" @selected($selectedEstado == 'prestado')>Prestado</option>
                                <option value="reservado" @selected($selectedEstado == 'reservado')>Reservado</option>
                                <option value="inactivo" @selected($selectedEstado == 'inactivo')>Inactivo</option>
                            </select>
                        </div>
                    </div>
                </form>
            </x-panel>

            {{-- Tabla de libros --}}
            <x-panel :padded="false">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm text-ink">
                        <caption class="sr-only">Listado de libros registrados en el catálogo</caption>
                        <thead class="border-b border-line-strong bg-guest-parchment text-xs font-bold uppercase text-primary">
                            <tr>
                                <th scope="col" class="px-6 py-4">ID</th>
                                <th scope="col" class="px-6 py-4">Título</th>
                                <th scope="col" class="px-6 py-4">ISBN</th>
                                <th scope="col" class="px-6 py-4">Stock</th>
                                <th scope="col" class="px-6 py-4">Estado</th>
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
                                        {{ $book->isbn }}
                                    </td>
                                    <td class="px-6 py-4 text-sm text-ink">
                                        {{ $book->stock }}
                                    </td>
                                    <td class="px-6 py-4">
                                        <x-status-badge :variant="$estadoVariants[$book->estado] ?? 'neutral'">
                                            {{ ucfirst($book->estado) }}
                                        </x-status-badge>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="flex flex-wrap items-center justify-center gap-2">
                                            @if(Auth::user()->hasPermission('books', 'read'))
                                                <x-action-link :href="route('books.show', $book)">
                                                    Ver
                                                </x-action-link>
                                            @endif

                                            @if(Auth::user()->hasPermission('books', 'update'))
                                                <x-action-link :href="route('books.edit', $book)" variant="edit">
                                                    Editar
                                                </x-action-link>
                                            @endif

                                            @if(Auth::user()->hasPermission('books', 'delete'))
                                                <x-action-link :href="route('books.destroy', $book)" variant="delete"
                                                    method="DELETE" confirm="¿Está seguro de eliminar este libro?">
                                                    Eliminar
                                                </x-action-link>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-6 py-4">
                                        @if ($hasFilters)
                                            <x-empty-state
                                                title="Sin resultados"
                                                description="No se encontraron libros para los filtros aplicados. Ajuste la búsqueda o límpiela para ver todo el catálogo." />
                                        @else
                                            <x-empty-state
                                                title="Aún no hay libros registrados"
                                                description="No se encontraron libros registrados en la base de datos.">
                                                @if (Auth::user()->hasPermission('books', 'create'))
                                                    @slot('action')
                                                        <a href="{{ route('books.create') }}"
                                                            class="inline-flex items-center rounded-md bg-primary px-5 py-2.5 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-parchment active:bg-primary-active">
                                                            Registrar el primer libro
                                                        </a>
                                                    @endslot
                                                @endif
                                            </x-empty-state>
                                        @endif
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-panel>

            {{-- Paginación --}}
            @if ($books->hasPages())
                <x-panel :padded="false" class="px-6 py-4">
                    {{ $books->links() }}
                </x-panel>
            @endif

        </div>
    </div>
</x-app-layout>
