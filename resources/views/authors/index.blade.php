<x-app-layout>
    @php
        $searchValue = $search ?? request('search');
        $hasFilters = $searchValue !== '' && $searchValue !== null;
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
                title="Gestión de autores"
                description="Administre el catálogo de autores registrados en la biblioteca.">
                @if (Auth::user()->hasPermission('authors', 'create'))
                    @slot('actions')
                        <a href="{{ route('authors.create') }}"
                            class="inline-flex items-center gap-2 rounded-md bg-primary px-5 py-2.5 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-parchment active:bg-primary-active">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                            </svg>
                            Nuevo autor
                        </a>
                    @endslot
                @endif
            </x-page-header>

            {{-- Buscador de autores --}}
            <x-panel :padded="false" class="p-4">
                <form action="{{ route('authors.index') }}" method="GET" class="flex flex-col gap-3 sm:flex-row">
                    <label for="authors-search" class="sr-only">Buscar autores</label>
                    <input type="text" id="authors-search" name="search" value="{{ $searchValue }}"
                        placeholder="Buscar por nombre o código..."
                        class="flex-1 rounded-md border-line-strong bg-input text-sm text-ink shadow-sm placeholder:text-muted focus:border-coffee focus:ring-2 focus:ring-coffee" />
                    <div class="flex gap-2">
                        <button type="submit"
                            class="inline-flex items-center rounded-md bg-primary px-4 py-2 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-parchment active:bg-primary-active">
                            Buscar
                        </button>
                        @if ($hasFilters)
                            <a href="{{ route('authors.index') }}"
                                class="inline-flex items-center rounded-md border border-line-strong bg-parchment px-4 py-2 text-xs font-bold uppercase tracking-widest text-coffee shadow-sm transition-colors duration-150 hover:border-coffee hover:bg-guest-parchment hover:text-ink focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-parchment">
                                Limpiar
                            </a>
                        @endif
                    </div>
                </form>
            </x-panel>

            {{-- Tabla de autores --}}
            <x-panel :padded="false">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm text-ink">
                        <caption class="sr-only">Listado de autores registrados en el catálogo</caption>
                        <thead class="border-b border-line-strong bg-guest-parchment text-xs font-bold uppercase text-primary">
                            <tr>
                                <th scope="col" class="px-6 py-4">ID</th>
                                <th scope="col" class="px-6 py-4">Nombre</th>
                                <th scope="col" class="px-6 py-4">Código</th>
                                <th scope="col" class="px-6 py-4">Estado</th>
                                <th scope="col" class="px-6 py-4 text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @forelse ($authors as $author)
                                <tr class="transition duration-150 hover:bg-paper">
                                    <td class="px-6 py-4 font-bold text-coffee">
                                        #{{ $author->id }}
                                    </td>
                                    <td class="px-6 py-4 font-semibold text-primary-active">
                                        {{ $author->name }}
                                    </td>
                                    <td class="px-6 py-4 text-sm text-coffee">
                                        {{ $author->code }}
                                    </td>
                                    <td class="px-6 py-4">
                                        <x-status-badge :variant="$author->status ? 'success' : 'neutral'">
                                            {{ $author->status ? 'Activo' : 'Inactivo' }}
                                        </x-status-badge>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="flex flex-wrap items-center justify-center gap-2">
                                            @if(Auth::user()->hasPermission('authors', 'read'))
                                                <x-action-link :href="route('authors.show', $author)">
                                                    Ver
                                                </x-action-link>
                                            @endif

                                            @if(Auth::user()->hasPermission('authors', 'update'))
                                                <x-action-link :href="route('authors.edit', $author)" variant="edit">
                                                    Editar
                                                </x-action-link>
                                            @endif

                                            @if(Auth::user()->hasPermission('authors', 'delete'))
                                                <x-action-link :href="route('authors.destroy', $author)" variant="delete"
                                                    method="DELETE" confirm="¿Está seguro de eliminar este autor?">
                                                    Eliminar
                                                </x-action-link>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-6 py-4">
                                        @if ($hasFilters)
                                            <x-empty-state
                                                title="Sin resultados"
                                                :description="'No se encontraron autores para «'.$searchValue.'». Ajuste la búsqueda o límpiela para ver el directorio completo.'" />
                                        @else
                                            <x-empty-state
                                                title="Aún no hay autores registrados"
                                                description="No se encontraron autores registrados en la base de datos.">
                                                @if (Auth::user()->hasPermission('authors', 'create'))
                                                    @slot('action')
                                                        <a href="{{ route('authors.create') }}"
                                                            class="inline-flex items-center rounded-md bg-primary px-5 py-2.5 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-parchment active:bg-primary-active">
                                                            Registrar el primer autor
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
            @if ($authors->hasPages())
                <x-panel :padded="false" class="px-6 py-4">
                    {{ $authors->links() }}
                </x-panel>
            @endif

        </div>
    </div>
</x-app-layout>
