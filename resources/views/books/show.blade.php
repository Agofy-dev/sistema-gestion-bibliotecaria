<x-app-layout>
    @php
        $estadoVariants = [
            'disponible' => 'success',
            'prestado' => 'warning',
            'reservado' => 'info',
            'inactivo' => 'neutral',
        ];
    @endphp

    <div class="min-h-screen bg-paper py-10">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">

            {{-- Encabezado de la página --}}
            <x-page-header
                eyebrow="Acervo y catálogo"
                title="Detalle del libro"
                description="Información registrada del libro en la biblioteca.">
                @slot('breadcrumb')
                    <a href="{{ route('books.index') }}"
                        class="inline-flex items-center gap-1.5 text-muted transition-colors duration-150 hover:text-coffee">
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                        </svg>
                        Volver al catálogo de libros
                    </a>
                @endslot

                @if (Auth::user()->hasPermission('books', 'update'))
                    @slot('actions')
                        <a href="{{ route('books.edit', $book) }}"
                            class="inline-flex items-center rounded-md bg-primary px-5 py-2.5 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-parchment active:bg-primary-active">
                            Editar libro
                        </a>
                    @endslot
                @endif
            </x-page-header>

            {{-- Ficha del libro --}}
            <x-panel
                :title="$book->titulo"
                :description="'Libro #'.$book->id.' · '.$book->copies_count.' '.($book->copies_count === 1 ? 'ejemplar registrado' : 'ejemplares registrados')"
                :padded="false">
                <dl class="divide-y divide-line">
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Título</dt>
                        <dd class="text-sm font-semibold text-primary-active sm:col-span-2">{{ $book->titulo }}</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">ISBN</dt>
                        <dd class="text-sm text-coffee sm:col-span-2">{{ $book->isbn }}</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Descripción</dt>
                        <dd class="text-sm text-ink sm:col-span-2">{{ $book->descripcion ?? '—' }}</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Autores</dt>
                        <dd class="text-sm text-ink sm:col-span-2">
                            {{ $book->authors->isNotEmpty() ? $book->authors->pluck('name')->join(', ') : '—' }}
                        </dd>
                    </div>
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Categorías</dt>
                        <dd class="text-sm text-ink sm:col-span-2">
                            {{ $book->categories->isNotEmpty() ? $book->categories->pluck('name')->join(', ') : '—' }}
                        </dd>
                    </div>
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Colección</dt>
                        <dd class="text-sm text-ink sm:col-span-2">{{ $book->collection?->name ?? '—' }}</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Stock</dt>
                        <dd class="text-sm text-ink sm:col-span-2">{{ $book->stock }}</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Estado</dt>
                        <dd class="sm:col-span-2">
                            <x-status-badge :variant="$estadoVariants[$book->estado] ?? 'neutral'">
                                {{ ucfirst($book->estado) }}
                            </x-status-badge>
                        </dd>
                    </div>
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Registrado</dt>
                        <dd class="text-sm text-muted sm:col-span-2">{{ $book->created_at?->format('d/m/Y H:i') ?? '—' }}</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Actualizado</dt>
                        <dd class="text-sm text-muted sm:col-span-2">{{ $book->updated_at?->format('d/m/Y H:i') ?? '—' }}</dd>
                    </div>
                </dl>
            </x-panel>

            {{-- Ejemplares asociados --}}
            <x-panel :title="'Ejemplares asociados ('.$book->copies_count.')'" :padded="false">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm text-ink">
                        <caption class="sr-only">Ejemplares físicos asociados a este libro</caption>
                        <thead class="border-b border-line-strong bg-guest-parchment text-xs font-bold uppercase text-primary">
                            <tr>
                                <th scope="col" class="px-6 py-4">ID</th>
                                <th scope="col" class="px-6 py-4">Cota</th>
                                <th scope="col" class="px-6 py-4">Código de barras</th>
                                <th scope="col" class="px-6 py-4">Estante</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @forelse ($copies as $copy)
                                <tr class="transition duration-150 hover:bg-paper">
                                    <td class="px-6 py-4 font-bold text-coffee">
                                        #{{ $copy->id }}
                                    </td>
                                    <td class="px-6 py-4 font-semibold text-primary-active">
                                        {{ $copy->cota }}
                                    </td>
                                    <td class="px-6 py-4 text-sm text-coffee">
                                        {{ $copy->barcode }}
                                    </td>
                                    <td class="px-6 py-4 text-sm text-ink">
                                        {{ $copy->bookCase?->name ?? '—' }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-6 py-4">
                                        <x-empty-state
                                            title="Sin ejemplares asociados"
                                            description="Este libro aún no tiene ejemplares registrados en el inventario." />
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-panel>

            {{-- Paginación de ejemplares --}}
            @if($copies->hasPages())
                <x-panel :padded="false" class="px-6 py-4">
                    {{ $copies->links() }}
                </x-panel>
            @endif

        </div>
    </div>
</x-app-layout>
