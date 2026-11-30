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
                title="Gestión de Ejemplares"
                description="Administre los ejemplares físicos en las ubicaciones de la biblioteca.">
                @if (Auth::user()->hasPermission('book_copies', 'create'))
                    <x-slot name="actions">
                        <a href="{{ route('book-copies.create') }}"
                           class="inline-flex items-center justify-center gap-2 rounded-md bg-primary px-4 py-2.5 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 active:bg-primary-active">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                            </svg>
                            Nuevo Ejemplar
                        </a>
                    </x-slot>
                @endif
            </x-page-header>

            <x-panel>
                <form action="{{ route('book-copies.index') }}" method="GET" class="flex flex-col gap-3 sm:flex-row">
                    <label for="book-copies-search" class="sr-only">Buscar ejemplares</label>
                    <input id="book-copies-search" type="text" name="search" value="{{ $search ?? request('search') }}"
                           placeholder="Buscar por código de barras, cota o libro..."
                           class="w-full flex-1 rounded-md border-line-strong bg-parchment text-sm text-ink shadow-sm placeholder:text-muted focus:border-coffee focus:ring-coffee" />
                    <div class="flex gap-2">
                        <button type="submit"
                                class="inline-flex items-center justify-center rounded-md bg-primary px-4 py-2 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 active:bg-primary-active">
                            Buscar
                        </button>
                        @if(($search ?? request('search')) !== '' && ($search ?? request('search')) !== null)
                            <a href="{{ route('book-copies.index') }}"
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
                                <th scope="col" class="whitespace-nowrap px-4 py-3">Libro</th>
                                <th scope="col" class="whitespace-nowrap px-4 py-3">Código de barras</th>
                                <th scope="col" class="whitespace-nowrap px-4 py-3">Estante</th>
                                <th scope="col" class="whitespace-nowrap px-4 py-3">Cota / Nivel</th>
                                <th scope="col" class="whitespace-nowrap px-4 py-3">Estado</th>
                                <th scope="col" class="whitespace-nowrap px-4 py-3 text-right">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @forelse ($copies as $copy)
                                <tr class="transition-colors duration-150 hover:bg-guest-parchment/60">
                                    <td class="px-4 py-3 font-bold text-coffee">
                                        #{{ $copy->id }}
                                    </td>
                                    <td class="px-4 py-3 font-semibold text-ink">
                                        {{ $copy->book?->titulo ?? '—' }}
                                    </td>
                                    <td class="px-4 py-3 text-coffee">
                                        {{ $copy->barcode }}
                                    </td>
                                    <td class="px-4 py-3">
                                        <span class="inline-flex flex-wrap items-center gap-2">
                                            <span>{{ $copy->bookCase?->name ?? '—' }}</span>
                                            @if($copy->bookCase?->trashed())
                                                <x-status-badge variant="warning">Eliminada</x-status-badge>
                                            @endif
                                        </span>
                                    </td>
                                    <td class="px-4 py-3">
                                        {{ $copy->cota }} / {{ $copy->shelf_level }}
                                    </td>
                                    <td class="px-4 py-3">
                                        @if ($copy->status)
                                            <x-status-badge variant="success" dot>Activo</x-status-badge>
                                        @else
                                            <x-status-badge variant="neutral" dot>Inactivo</x-status-badge>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="flex flex-wrap items-center justify-end gap-2">
                                            @if (Auth::user()->hasPermission('book_copies', 'read'))
                                                <x-action-link :href="route('book-copies.show', $copy)" variant="view">Ver</x-action-link>
                                            @endif
                                            @if (Auth::user()->hasPermission('book_copies', 'update'))
                                                <x-action-link :href="route('book-copies.edit', $copy)" variant="edit">Editar</x-action-link>
                                            @endif
                                            @if (Auth::user()->hasPermission('book_copies', 'delete'))
                                                <x-action-link :href="route('book-copies.destroy', $copy)" variant="delete"
                                                               method="DELETE" confirm="¿Está seguro de eliminar este ejemplar?">Eliminar</x-action-link>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="p-0">
                                        @if(($search ?? request('search')) !== '' && ($search ?? request('search')) !== null)
                                            <x-empty-state
                                                title="Sin ejemplares para esta búsqueda"
                                                description="No se encontraron ejemplares para «{{ $search ?? request('search') }}». Revise el término o limpie el filtro." />
                                        @else
                                            <x-empty-state
                                                title="Aún no hay ejemplares registrados"
                                                description="Registre el primer ejemplar físico para comenzar a controlar el acervo de la biblioteca.">
                                                @if (Auth::user()->hasPermission('book_copies', 'create'))
                                                    <x-slot name="action">
                                                        <a href="{{ route('book-copies.create') }}"
                                                           class="inline-flex items-center justify-center gap-2 rounded-md bg-primary px-4 py-2 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 active:bg-primary-active">
                                                            Registrar ejemplar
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

                @if ($copies->hasPages())
                    <x-slot name="footer">
                        {{ $copies->links() }}
                    </x-slot>
                @endif
            </x-panel>

        </div>
    </div>
</x-app-layout>
