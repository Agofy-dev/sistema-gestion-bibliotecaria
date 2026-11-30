<x-app-layout>
    <div class="min-h-screen bg-paper py-8 sm:py-10">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">

            @if (session('success'))
                <x-alert type="success" :message="session('success')" />
            @endif

            @if (session('error'))
                <x-alert type="error" :message="session('error')" />
            @endif

            <x-page-header
                eyebrow="Acervo y catálogo"
                title="Gestión de Colecciones"
                description="Administre las colecciones bibliográficas registradas en la biblioteca.">
                @if (Auth::user()->hasPermission('book_collections', 'create'))
                    <x-slot name="actions">
                        <a href="{{ route('book-collections.create') }}"
                           class="inline-flex items-center justify-center gap-2 rounded-md bg-primary px-4 py-2.5 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 active:bg-primary-active">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                            </svg>
                            Nueva Colección
                        </a>
                    </x-slot>
                @endif
            </x-page-header>

            <x-panel>
                <form action="{{ route('book-collections.index') }}" method="GET" class="flex flex-col gap-3 sm:flex-row">
                    <label for="book-collections-search" class="sr-only">Buscar colecciones</label>
                    <input id="book-collections-search" type="text" name="search" value="{{ $search ?? request('search') }}"
                           placeholder="Buscar por nombre o código..."
                           class="w-full flex-1 rounded-md border-line-strong bg-parchment text-sm text-ink shadow-sm placeholder:text-muted focus:border-coffee focus:ring-coffee" />
                    <div class="flex gap-2">
                        <button type="submit"
                                class="inline-flex items-center justify-center rounded-md bg-primary px-4 py-2 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 active:bg-primary-active">
                            Buscar
                        </button>
                        @if(($search ?? request('search')) !== '' && ($search ?? request('search')) !== null)
                            <a href="{{ route('book-collections.index') }}"
                               class="inline-flex items-center justify-center rounded-md border border-line-strong bg-parchment px-4 py-2 text-xs font-bold uppercase tracking-widest text-coffee shadow-sm transition-colors duration-150 hover:border-coffee hover:bg-guest-parchment focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2">
                                Limpiar
                            </a>
                        @endif
                    </div>
                </form>
            </x-panel>

            <x-panel :padded="false">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm text-ink">
                        <thead class="border-b border-line-strong bg-guest-parchment text-xs font-bold uppercase tracking-wider text-primary">
                            <tr>
                                <th scope="col" class="whitespace-nowrap px-4 py-3">ID</th>
                                <th scope="col" class="whitespace-nowrap px-4 py-3">Nombre</th>
                                <th scope="col" class="whitespace-nowrap px-4 py-3">Código</th>
                                <th scope="col" class="whitespace-nowrap px-4 py-3">Estado</th>
                                <th scope="col" class="whitespace-nowrap px-4 py-3 text-right">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @forelse ($collections as $collection)
                                <tr class="transition-colors duration-150 hover:bg-guest-parchment/60">
                                    <td class="px-4 py-3 font-bold text-coffee">
                                        #{{ $collection->id }}
                                    </td>
                                    <td class="px-4 py-3 font-semibold text-ink">
                                        {{ $collection->name }}
                                    </td>
                                    <td class="px-4 py-3 text-coffee">
                                        {{ $collection->code }}
                                    </td>
                                    <td class="px-4 py-3">
                                        @if ($collection->status)
                                            <x-status-badge variant="success" dot>Activo</x-status-badge>
                                        @else
                                            <x-status-badge variant="neutral" dot>Inactivo</x-status-badge>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="flex flex-wrap items-center justify-end gap-2">
                                            @if (Auth::user()->hasPermission('book_collections', 'read'))
                                                <x-action-link :href="route('book-collections.show', $collection)" variant="view">Ver</x-action-link>
                                            @endif
                                            @if (Auth::user()->hasPermission('book_collections', 'update'))
                                                <x-action-link :href="route('book-collections.edit', $collection)" variant="edit">Editar</x-action-link>
                                            @endif
                                            @if (Auth::user()->hasPermission('book_collections', 'delete'))
                                                <x-action-link :href="route('book-collections.destroy', $collection)" variant="delete"
                                                               method="DELETE" confirm="¿Está seguro de eliminar esta colección?">Eliminar</x-action-link>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="p-0">
                                        @if(($search ?? request('search')) !== '' && ($search ?? request('search')) !== null)
                                            <x-empty-state
                                                title="Sin colecciones para esta búsqueda"
                                                description="No se encontraron colecciones para «{{ $search ?? request('search') }}». Revise el término o limpie el filtro." />
                                        @else
                                            <x-empty-state
                                                title="Aún no hay colecciones registradas"
                                                description="Cree la primera colección bibliográfica para agrupar el acervo de la biblioteca.">
                                                @if (Auth::user()->hasPermission('book_collections', 'create'))
                                                    <x-slot name="action">
                                                        <a href="{{ route('book-collections.create') }}"
                                                           class="inline-flex items-center justify-center gap-2 rounded-md bg-primary px-4 py-2 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 active:bg-primary-active">
                                                            Crear colección
                                                        </a>
                                                    </x-slot>
                                                @endif
                                            </x-empty-state>
                                        @endif
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($collections->hasPages())
                    <x-slot name="footer">
                        {{ $collections->links() }}
                    </x-slot>
                @endif
            </x-panel>

        </div>
    </div>
</x-app-layout>
