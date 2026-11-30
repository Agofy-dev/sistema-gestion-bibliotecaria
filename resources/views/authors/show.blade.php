<x-app-layout>
    <div class="min-h-screen bg-paper py-10">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">

            {{-- Encabezado de la página --}}
            <x-page-header
                eyebrow="Acervo y catálogo"
                title="Detalle del autor"
                description="Información registrada del autor en la biblioteca.">
                @slot('breadcrumb')
                    <a href="{{ route('authors.index') }}"
                        class="inline-flex items-center gap-1.5 text-muted transition-colors duration-150 hover:text-coffee">
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                        </svg>
                        Volver al directorio de autores
                    </a>
                @endslot

                @if (Auth::user()->hasPermission('authors', 'update'))
                    @slot('actions')
                        <a href="{{ route('authors.edit', $author) }}"
                            class="inline-flex items-center rounded-md bg-primary px-5 py-2.5 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-parchment active:bg-primary-active">
                            Editar autor
                        </a>
                    @endslot
                @endif
            </x-page-header>

            {{-- Ficha del autor --}}
            <x-panel
                :title="$author->name"
                :description="'Autor #'.$author->id"
                :padded="false">
                <dl class="divide-y divide-line">
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Nombre</dt>
                        <dd class="text-sm font-semibold text-primary-active sm:col-span-2">{{ $author->name }}</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Código</dt>
                        <dd class="text-sm text-coffee sm:col-span-2">{{ $author->code }}</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Estado</dt>
                        <dd class="sm:col-span-2">
                            <x-status-badge :variant="$author->status ? 'success' : 'neutral'">
                                {{ $author->status ? 'Activo' : 'Inactivo' }}
                            </x-status-badge>
                        </dd>
                    </div>
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Registrado</dt>
                        <dd class="text-sm text-muted sm:col-span-2">{{ $author->created_at?->format('d/m/Y H:i') ?? '—' }}</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Actualizado</dt>
                        <dd class="text-sm text-muted sm:col-span-2">{{ $author->updated_at?->format('d/m/Y H:i') ?? '—' }}</dd>
                    </div>
                </dl>
            </x-panel>

        </div>
    </div>
</x-app-layout>
