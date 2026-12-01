<x-app-layout>
    <div class="min-h-screen bg-paper py-10">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">

            <x-encabezado-pagina
                eyebrow="Acervo y catálogo"
                title="Ficha de la obra"
                description="Datos bibliográficos registrados y disponibilidad actual de los ejemplares.">
                <x-slot name="actions">
                    <a href="{{ route('catalog.index') }}"
                       class="inline-flex items-center justify-center rounded-md border border-line-strong bg-parchment px-4 py-2 text-xs font-bold uppercase tracking-widest text-coffee shadow-sm transition-colors duration-150 hover:border-coffee hover:bg-surface-muted">
                        Volver al catálogo
                    </a>
                </x-slot>
            </x-encabezado-pagina>

            <x-panel
                :title="$book->titulo"
                :description="'Libro #'.$book->id.' · '.$book->copies_count.' '.($book->copies_count === 1 ? 'ejemplar registrado' : 'ejemplares registrados')"
                :padded="false">
                <dl class="divide-y divide-line">
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Autores</dt>
                        <dd class="text-sm text-ink sm:col-span-2">{{ $book->authors->isNotEmpty() ? $book->authors->pluck('nombre')->join(', ') : '—' }}</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Edición</dt>
                        <dd class="text-sm text-ink sm:col-span-2">{{ $book->edicion ?? '—' }}</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Publicación</dt>
                        <dd class="text-sm text-ink sm:col-span-2">
                            {{ $book->ciudad_publicacion ?? '—' }}
                            @if ($book->editorial) · {{ $book->editorial }} @endif
                            @if ($book->anio_publicacion) · {{ $book->anio_publicacion }} @endif
                        </dd>
                    </div>
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Páginas / Tomo</dt>
                        <dd class="text-sm text-ink sm:col-span-2">
                            {{ $book->numero_paginas ?? '—' }}
                            @if ($book->volumen) · {{ $book->volumen }} @endif
                        </dd>
                    </div>
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">ISBN</dt>
                        <dd class="text-sm text-ink sm:col-span-2">{{ $book->isbn ?? '—' }}</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Dewey / Cutter</dt>
                        <dd class="text-sm text-ink sm:col-span-2">{{ $book->codigo_dewey_cutter ?? '—' }}</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Categorías</dt>
                        <dd class="text-sm text-ink sm:col-span-2">{{ $book->categories->isNotEmpty() ? $book->categories->pluck('nombre')->join(', ') : '—' }}</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Colecciones</dt>
                        <dd class="text-sm text-ink sm:col-span-2">{{ $book->collections->isNotEmpty() ? $book->collections->pluck('nombre')->join(', ') : '—' }}</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Observaciones</dt>
                        <dd class="text-sm text-ink sm:col-span-2">{{ $book->observaciones ?? '—' }}</dd>
                    </div>
                </dl>
            </x-panel>

            @if ($canSeeAvailability)
                <x-panel :padded="false" title="Disponibilidad" description="Estado actual de cada ejemplar. La consulta no equivale a la autorización de uso.">
                    <div class="grid grid-cols-1 gap-4 border-b border-line px-6 py-4 sm:grid-cols-3">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wider text-coffee">Ejemplares registrados</p>
                            <p class="mt-1 text-2xl font-serif font-bold text-ink">{{ $book->copies_count }}</p>
                        </div>
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wider text-coffee">Disponibles ahora</p>
                            <p class="mt-1 text-2xl font-serif font-bold text-success">{{ $availableCount }}</p>
                        </div>
                        <div class="flex items-end">
                            <p class="text-xs text-muted">Un ejemplar está disponible solo si su estado operativo es ACTIVO, no tiene lectura activa y su última inspección válida no indica daños.</p>
                        </div>
                    </div>

                    @if ($copies->isEmpty())
                        <x-estado-vacio
                            title="Obra sin ejemplares registrados"
                            description="No hay ejemplares físicos asociados a esta obra; por tanto, no existe disponibilidad actual." />
                    @else
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-line text-left text-sm text-ink">
                                <caption class="sr-only">Ejemplares y disponibilidad de la obra</caption>
                                <thead class="bg-surface-muted text-xs font-bold uppercase text-primary">
                                    <tr>
                                        <th scope="col" class="px-6 py-3">Ejemplar</th>
                                        <th scope="col" class="px-6 py-3">Estado</th>
                                        <th scope="col" class="px-6 py-3">Restricción</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-line">
                                    @foreach ($copies as $copy)
                                        @php
                                            $isAvailable = $copy->isAvailableFromSnapshot();
                                            $onReading = $copy->lectura_activa_id !== null;

                                            $estado = match (true) {
                                                $copy->estado_operativo !== \App\Models\BookCopy::STATUS_ACTIVO => 'No disponible',
                                                $onReading => 'En sala',
                                                ! $isAvailable => 'No disponible',
                                                default => 'Disponible',
                                            };

                                            $variant = match ($estado) {
                                                'Disponible' => 'success',
                                                'En sala' => 'info',
                                                default => 'neutral',
                                            };
                                        @endphp
                                        <tr class="transition hover:bg-paper">
                                            <td class="px-6 py-3 font-semibold text-ink">#{{ $copy->id }}</td>
                                            <td class="px-6 py-3">
                                                <x-etiqueta-estado :variant="$variant" dot>{{ $estado }}</x-etiqueta-estado>
                                            </td>
                                            <td class="px-6 py-3">
                                                @if ($copy->es_restringido)
                                                    <x-etiqueta-estado variant="warning">Solo consulta con el Director</x-etiqueta-estado>
                                                @else
                                                    <span class="text-xs text-muted">Consulta ordinaria</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </x-panel>
            @else
                <x-panel title="Disponibilidad" description="Su cuenta no tiene el permiso de consulta de disponibilidad.">
                    <p class="text-sm text-muted">Puede consultar la ficha bibliográfica, pero no el estado de los ejemplares.</p>
                </x-panel>
            @endif
        </div>
    </div>
</x-app-layout>
