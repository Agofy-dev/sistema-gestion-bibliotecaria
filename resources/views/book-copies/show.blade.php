<x-app-layout>
    @php
        $statusVariants = [
            \App\Models\BookCopy::STATUS_ACTIVO => 'success',
            \App\Models\BookCopy::STATUS_PERDIDO => 'danger',
            \App\Models\BookCopy::STATUS_DE_BAJA => 'neutral',
        ];
    @endphp

    <div class="min-h-screen bg-paper py-8 sm:py-10">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">

            <x-encabezado-pagina
                eyebrow="Acervo y catálogo"
                title="Detalle del Ejemplar"
                description="Información registrada del ejemplar físico.">
                <x-slot name="actions">
                    <a href="{{ route('book-copies.index') }}"
                       class="inline-flex items-center justify-center rounded-md border border-line-strong bg-parchment px-5 py-2.5 text-xs font-bold uppercase tracking-widest text-coffee shadow-sm transition-colors duration-150 hover:border-coffee hover:bg-surface-muted focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2">
                        Volver
                    </a>
                    <a href="{{ route('book-copies.edit', $copy) }}"
                       class="inline-flex items-center justify-center rounded-md bg-primary px-5 py-2.5 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 active:bg-primary-active">
                        Editar
                    </a>
                </x-slot>
            </x-encabezado-pagina>

            <x-panel :padded="false" :title="$copy->codigo_barras" :description="'Ejemplar #'.$copy->id.' — '.($copy->book?->titulo ?? '—')">
                <dl class="divide-y divide-line">
                    <div class="grid grid-cols-1 gap-1 px-6 py-4 sm:grid-cols-3 sm:gap-2">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Obra</dt>
                        <dd class="text-sm font-semibold text-ink sm:col-span-2">{{ $copy->book?->titulo ?? '—' }}</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-1 px-6 py-4 sm:grid-cols-3 sm:gap-2">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Donación de procedencia</dt>
                        <dd class="text-sm text-ink sm:col-span-2">
                            @if ($copy->donation)
                                <span class="block font-semibold">
                                    @if (Auth::user()->tienePermiso('registrar_donaciones'))
                                        <a href="{{ route('donations.show', $copy->donation) }}" class="text-coffee underline-offset-2 hover:underline">
                                            Donación #{{ $copy->donation->id }}
                                        </a>
                                    @else
                                        Donación #{{ $copy->donation->id }}
                                    @endif
                                    · {{ $copy->donation->donor?->nombre ?? '—' }}
                                </span>
                                <span class="block text-xs text-muted">
                                    {{ $copy->donation->recibida_en?->format('d/m/Y') }} · {{ $copy->donation->typeLabel() }}
                                </span>
                            @else
                                —
                            @endif
                        </dd>
                    </div>
                    <div class="grid grid-cols-1 gap-1 px-6 py-4 sm:grid-cols-3 sm:gap-2">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Código de barras</dt>
                        <dd class="text-sm text-ink sm:col-span-2">{{ $copy->codigo_barras }}</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-1 px-6 py-4 sm:grid-cols-3 sm:gap-2">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Restringido</dt>
                        <dd class="sm:col-span-2">
                            <x-etiqueta-estado :variant="$copy->es_restringido ? 'warning' : 'neutral'">
                                {{ $copy->es_restringido ? 'Sí, uso restringido' : 'No' }}
                            </x-etiqueta-estado>
                        </dd>
                    </div>
                    <div class="grid grid-cols-1 gap-1 px-6 py-4 sm:grid-cols-3 sm:gap-2">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Estado operativo</dt>
                        <dd class="sm:col-span-2">
                            <x-etiqueta-estado :variant="$statusVariants[$copy->estado_operativo] ?? 'neutral'" dot>
                                {{ $copy->estado_operativo }}
                            </x-etiqueta-estado>
                        </dd>
                    </div>
                    <div class="grid grid-cols-1 gap-1 px-6 py-4 sm:grid-cols-3 sm:gap-2">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Disponibilidad</dt>
                        <dd class="sm:col-span-2">
                            <x-etiqueta-estado :variant="$copy->is_available ? 'success' : 'neutral'" dot>
                                {{ $copy->is_available ? 'Disponible' : 'No disponible' }}
                            </x-etiqueta-estado>
                        </dd>
                    </div>
                </dl>
            </x-panel>

        </div>
    </div>
</x-app-layout>
