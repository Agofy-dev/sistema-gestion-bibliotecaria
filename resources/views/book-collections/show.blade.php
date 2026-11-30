<x-app-layout>
    <div class="min-h-screen bg-paper py-8 sm:py-10">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">

            <x-page-header
                eyebrow="Acervo y catálogo"
                title="Detalle de la Colección"
                description="Información registrada de la colección bibliográfica.">
                <x-slot name="breadcrumb">
                    <a href="{{ route('book-collections.index') }}" class="transition-colors duration-150 hover:text-coffee focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2">Colecciones</a>
                    <span aria-hidden="true"> / </span>
                    <span class="text-coffee">#{{ $collection->id }}</span>
                </x-slot>
                <x-slot name="actions">
                    <a href="{{ route('book-collections.index') }}"
                       class="inline-flex items-center justify-center rounded-md border border-line-strong bg-parchment px-5 py-2.5 text-xs font-bold uppercase tracking-widest text-coffee shadow-sm transition-colors duration-150 hover:border-coffee hover:bg-guest-parchment focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2">
                        Volver
                    </a>
                    <a href="{{ route('book-collections.edit', $collection) }}"
                       class="inline-flex items-center justify-center rounded-md bg-primary px-5 py-2.5 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 active:bg-primary-active">
                        Editar
                    </a>
                </x-slot>
            </x-page-header>

            <x-panel :padded="false" :title="$collection->name"
                     :description="'Colección #'.$collection->id.' · '.$collection->books_count.' '.($collection->books_count === 1 ? 'libro asociado' : 'libros asociados')">
                <dl class="divide-y divide-line">
                    <div class="grid grid-cols-1 gap-1 px-6 py-4 sm:grid-cols-3 sm:gap-2">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Nombre</dt>
                        <dd class="text-sm font-semibold text-ink sm:col-span-2">{{ $collection->name }}</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-1 px-6 py-4 sm:grid-cols-3 sm:gap-2">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Código</dt>
                        <dd class="text-sm text-ink sm:col-span-2">{{ $collection->code }}</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-1 px-6 py-4 sm:grid-cols-3 sm:gap-2">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Estado</dt>
                        <dd class="text-sm text-ink sm:col-span-2">
                            @if ($collection->status)
                                <x-status-badge variant="success" dot>Activo</x-status-badge>
                            @else
                                <x-status-badge variant="neutral" dot>Inactivo</x-status-badge>
                            @endif
                        </dd>
                    </div>
                    <div class="grid grid-cols-1 gap-1 px-6 py-4 sm:grid-cols-3 sm:gap-2">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Registrada</dt>
                        <dd class="text-sm text-muted sm:col-span-2">{{ $collection->created_at?->format('d/m/Y H:i') ?? '—' }}</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-1 px-6 py-4 sm:grid-cols-3 sm:gap-2">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Actualizada</dt>
                        <dd class="text-sm text-muted sm:col-span-2">{{ $collection->updated_at?->format('d/m/Y H:i') ?? '—' }}</dd>
                    </div>
                </dl>
            </x-panel>

            <x-panel :padded="false" title="Libros asociados" :description="$collection->books_count.' '.($collection->books_count === 1 ? 'libro' : 'libros')">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm text-ink">
                        <thead class="border-b border-line-strong bg-guest-parchment text-xs font-bold uppercase tracking-wider text-primary">
                            <tr>
                                <th scope="col" class="whitespace-nowrap px-4 py-3">ID</th>
                                <th scope="col" class="whitespace-nowrap px-4 py-3">Título</th>
                                <th scope="col" class="whitespace-nowrap px-4 py-3">ISBN</th>
                                <th scope="col" class="whitespace-nowrap px-4 py-3">Estado</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @forelse ($books as $book)
                                <tr class="transition-colors duration-150 hover:bg-guest-parchment/60">
                                    <td class="px-4 py-3 font-bold text-coffee">
                                        #{{ $book->id }}
                                    </td>
                                    <td class="px-4 py-3 font-semibold text-ink">
                                        {{ $book->titulo }}
                                    </td>
                                    <td class="px-4 py-3 text-coffee">
                                        {{ $book->isbn }}
                                    </td>
                                    <td class="px-4 py-3">
                                        @php
                                            $estadoVariant = match ($book->estado) {
                                                \App\Models\Book::STATUS_DISPONIBLE => 'success',
                                                \App\Models\Book::STATUS_PRESTADO => 'info',
                                                \App\Models\Book::STATUS_RESERVADO => 'warning',
                                                default => 'neutral',
                                            };
                                        @endphp
                                        <x-status-badge :variant="$estadoVariant">{{ ucfirst($book->estado) }}</x-status-badge>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="p-0">
                                        <x-empty-state
                                            title="Esta colección aún no tiene libros asociados"
                                            description="Asigne libros a la colección desde el catálogo para verlos reflejados aquí." />
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($books->hasPages())
                    <x-slot name="footer">
                        {{ $books->links() }}
                    </x-slot>
                @endif
            </x-panel>

        </div>
    </div>
</x-app-layout>
