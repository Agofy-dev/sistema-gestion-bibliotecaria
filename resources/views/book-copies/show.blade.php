<x-app-layout>
    <div class="min-h-screen bg-paper py-8 sm:py-10">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">

            <x-page-header
                eyebrow="Acervo y catálogo"
                title="Detalle del Ejemplar"
                description="Información registrada del ejemplar físico.">
                <x-slot name="breadcrumb">
                    <a href="{{ route('book-copies.index') }}" class="transition-colors duration-150 hover:text-coffee focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2">Ejemplares</a>
                    <span aria-hidden="true"> / </span>
                    <span class="text-coffee">#{{ $copy->id }}</span>
                </x-slot>
                <x-slot name="actions">
                    <a href="{{ route('book-copies.index') }}"
                       class="inline-flex items-center justify-center rounded-md border border-line-strong bg-parchment px-5 py-2.5 text-xs font-bold uppercase tracking-widest text-coffee shadow-sm transition-colors duration-150 hover:border-coffee hover:bg-guest-parchment focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2">
                        Volver
                    </a>
                    <a href="{{ route('book-copies.edit', $copy) }}"
                       class="inline-flex items-center justify-center rounded-md bg-primary px-5 py-2.5 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 active:bg-primary-active">
                        Editar
                    </a>
                </x-slot>
            </x-page-header>

            <x-panel :padded="false" :title="$copy->barcode" :description="'Ejemplar #'.$copy->id.' — '.($copy->book?->titulo ?? '—')">
                <dl class="divide-y divide-line">
                    <div class="grid grid-cols-1 gap-1 px-6 py-4 sm:grid-cols-3 sm:gap-2">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Libro</dt>
                        <dd class="text-sm font-semibold text-ink sm:col-span-2">{{ $copy->book?->titulo ?? '—' }}</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-1 px-6 py-4 sm:grid-cols-3 sm:gap-2">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Estante</dt>
                        <dd class="text-sm text-ink sm:col-span-2">{{ $copy->bookCase?->name ?? '—' }}</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-1 px-6 py-4 sm:grid-cols-3 sm:gap-2">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Cota</dt>
                        <dd class="text-sm text-ink sm:col-span-2">{{ $copy->cota }}</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-1 px-6 py-4 sm:grid-cols-3 sm:gap-2">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Código de barras</dt>
                        <dd class="text-sm text-ink sm:col-span-2">{{ $copy->barcode }}</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-1 px-6 py-4 sm:grid-cols-3 sm:gap-2">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Nivel</dt>
                        <dd class="text-sm text-ink sm:col-span-2">{{ $copy->shelf_level }}</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-1 px-6 py-4 sm:grid-cols-3 sm:gap-2">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Condición</dt>
                        <dd class="text-sm text-ink sm:col-span-2">
                            @php
                                $conditionVariant = match ($copy->condition) {
                                    'nuevo' => 'success',
                                    'bueno' => 'neutral',
                                    'regular' => 'warning',
                                    'deteriorado' => 'danger',
                                    default => 'neutral',
                                };
                            @endphp
                            <x-status-badge :variant="$conditionVariant">{{ ucfirst($copy->condition) }}</x-status-badge>
                        </dd>
                    </div>
                    <div class="grid grid-cols-1 gap-1 px-6 py-4 sm:grid-cols-3 sm:gap-2">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Estado</dt>
                        <dd class="text-sm text-ink sm:col-span-2">
                            @if($copy->status)
                                <x-status-badge variant="success" dot>Disponible</x-status-badge>
                            @else
                                <x-status-badge variant="neutral" dot>No disponible</x-status-badge>
                            @endif
                        </dd>
                    </div>
                </dl>
            </x-panel>

        </div>
    </div>
</x-app-layout>
