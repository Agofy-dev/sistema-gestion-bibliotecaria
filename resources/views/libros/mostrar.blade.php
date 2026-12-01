<x-app-layout>
    @php
        $variantesEstado = [
            \App\Models\Ejemplar::ESTADO_ACTIVO => 'success',
            \App\Models\Ejemplar::ESTADO_PERDIDO => 'danger',
            \App\Models\Ejemplar::ESTADO_DE_BAJA => 'neutral',
        ];
    @endphp

    <div class="min-h-screen bg-paper py-10">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">

            <x-encabezado-pagina
                eyebrow="Acervo y catálogo"
                title="Detalle del libro"
                description="Ficha bibliográfica registrada en la biblioteca.">

                @if (Auth::user()->tienePermiso('gestionar_libros'))
                    @slot('actions')
                        <a href="{{ route('libros.editar', $libro) }}"
                            class="inline-flex items-center rounded-md bg-primary px-5 py-2.5 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-parchment active:bg-primary-active">
                            Editar libro
                        </a>
                    @endslot
                @endif
            </x-encabezado-pagina>

            <x-panel
                :title="$libro->titulo"
                :description="'Libro #'.$libro->id.' · '.$libro->ejemplares_count.' '.($libro->ejemplares_count === 1 ? 'ejemplar registrado' : 'ejemplares registrados')"
                :padded="false">
                <dl class="divide-y divide-line">
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Título</dt>
                        <dd class="text-sm font-semibold text-primary-active sm:col-span-2">{{ $libro->titulo }}</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">ISBN</dt>
                        <dd class="text-sm text-coffee sm:col-span-2">{{ $libro->isbn ?? '—' }}</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Edición</dt>
                        <dd class="text-sm text-ink sm:col-span-2">{{ $libro->edicion ?? '—' }}</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Publicación</dt>
                        <dd class="text-sm text-ink sm:col-span-2">
                            {{ $libro->ciudad_publicacion ?? '—' }}
                            @if ($libro->editorial)
                                · {{ $libro->editorial }}
                            @endif
                            @if ($libro->anio_publicacion)
                                · {{ $libro->anio_publicacion }}
                            @endif
                        </dd>
                    </div>
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Páginas / Tomo</dt>
                        <dd class="text-sm text-ink sm:col-span-2">
                            {{ $libro->numero_paginas ?? '—' }}
                            @if ($libro->volumen)
                                · {{ $libro->volumen }}
                            @endif
                        </dd>
                    </div>
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Dewey / Cutter</dt>
                        <dd class="text-sm text-ink sm:col-span-2">{{ $libro->codigo_dewey_cutter ?? '—' }}</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Autores</dt>
                        <dd class="text-sm text-ink sm:col-span-2">
                            {{ $libro->autores->isNotEmpty() ? $libro->autores->pluck('nombre')->join(', ') : '—' }}
                        </dd>
                    </div>
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Categorías</dt>
                        <dd class="text-sm text-ink sm:col-span-2">
                            {{ $libro->categorias->isNotEmpty() ? $libro->categorias->pluck('nombre')->join(', ') : '—' }}
                        </dd>
                    </div>
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Colecciones</dt>
                        <dd class="text-sm text-ink sm:col-span-2">
                            {{ $libro->colecciones->isNotEmpty() ? $libro->colecciones->pluck('nombre')->join(', ') : '—' }}
                        </dd>
                    </div>
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Observaciones</dt>
                        <dd class="text-sm text-ink sm:col-span-2">{{ $libro->observaciones ?? '—' }}</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Registrado</dt>
                        <dd class="text-sm text-muted sm:col-span-2">{{ $libro->created_at?->format('d/m/Y H:i') ?? '—' }}</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Actualizado</dt>
                        <dd class="text-sm text-muted sm:col-span-2">{{ $libro->updated_at?->format('d/m/Y H:i') ?? '—' }}</dd>
                    </div>
                </dl>
            </x-panel>

            <x-panel :title="'Ejemplares asociados ('.$libro->ejemplares_count.')'" :padded="false">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm text-ink">
                        <caption class="sr-only">Ejemplares físicos asociados a esta obra</caption>
                        <thead class="border-b border-line-strong bg-surface-muted text-xs font-bold uppercase text-primary">
                            <tr>
                                <th scope="col" class="px-6 py-4">ID</th>
                                <th scope="col" class="px-6 py-4">Código de barras</th>
                                <th scope="col" class="px-6 py-4">Restringido</th>
                                <th scope="col" class="px-6 py-4">Estado operativo</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @forelse ($ejemplares as $ejemplar)
                                <tr class="transition duration-150 hover:bg-paper">
                                    <td class="px-6 py-4 font-bold text-coffee">
                                        #{{ $ejemplar->id }}
                                    </td>
                                    <td class="px-6 py-4 text-sm text-coffee">
                                        {{ $ejemplar->codigo_barras }}
                                    </td>
                                    <td class="px-6 py-4">
                                        <x-etiqueta-estado :variant="$ejemplar->es_restringido ? 'warning' : 'neutral'">
                                            {{ $ejemplar->es_restringido ? 'Sí' : 'No' }}
                                        </x-etiqueta-estado>
                                    </td>
                                    <td class="px-6 py-4">
                                        <x-etiqueta-estado :variant="$variantesEstado[$ejemplar->estado_operativo] ?? 'neutral'">
                                            {{ $ejemplar->estado_operativo }}
                                        </x-etiqueta-estado>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-6 py-4">
                                        <x-estado-vacio
                                            title="Sin ejemplares asociados"
                                            description="Este libro aún no tiene ejemplares registrados en el inventario." />
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-panel>

            @if($ejemplares->hasPages())
                <x-panel :padded="false" class="px-6 py-4">
                    {{ $ejemplares->links() }}
                </x-panel>
            @endif

        </div>
    </div>
</x-app-layout>
