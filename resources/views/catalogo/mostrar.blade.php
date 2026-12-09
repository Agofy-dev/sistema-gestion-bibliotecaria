<x-app-layout>
    <div class="min-h-screen bg-paper py-10">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">

            @if ($errors->any())
                <x-alerta type="error" :message="$errors->first()" />
            @endif

            <x-encabezado-pagina
                eyebrow="Acervo y catálogo"
                title="Ficha de la obra"
                description="Datos bibliográficos registrados y disponibilidad actual de los ejemplares.">
                <x-slot name="actions">
                    <a href="{{ route('catalogo.listar') }}"
                       class="inline-flex items-center justify-center rounded-md border border-line-strong bg-parchment px-4 py-2 text-xs font-bold uppercase tracking-widest text-coffee shadow-sm transition-colors duration-150 hover:border-coffee hover:bg-surface-muted">
                        Volver al catálogo
                    </a>
                </x-slot>
            </x-encabezado-pagina>

            <x-panel
                :title="$libro->titulo"
                :description="'Libro #'.$libro->id.' · '.$libro->ejemplares_count.' '.($libro->ejemplares_count === 1 ? 'ejemplar registrado' : 'ejemplares registrados')"
                :padded="false">
                <dl class="divide-y divide-line">
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Autores</dt>
                        <dd class="text-sm text-ink sm:col-span-2">{{ $libro->autores->isNotEmpty() ? $libro->autores->pluck('nombre')->join(', ') : '—' }}</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Edición</dt>
                        <dd class="text-sm text-ink sm:col-span-2">{{ $libro->edicion ?? '—' }}</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Publicación</dt>
                        <dd class="text-sm text-ink sm:col-span-2">
                            {{ $libro->ciudad_publicacion ?? '—' }}
                            @if ($libro->editorial) · {{ $libro->editorial }} @endif
                            @if ($libro->anio_publicacion) · {{ $libro->anio_publicacion }} @endif
                        </dd>
                    </div>
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Páginas / Tomo</dt>
                        <dd class="text-sm text-ink sm:col-span-2">
                            {{ $libro->numero_paginas ?? '—' }}
                            @if ($libro->volumen) · {{ $libro->volumen }} @endif
                        </dd>
                    </div>
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">ISBN</dt>
                        <dd class="text-sm text-ink sm:col-span-2">{{ $libro->isbn ?? '—' }}</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Dewey / Cutter</dt>
                        <dd class="text-sm text-ink sm:col-span-2">{{ $libro->codigo_dewey_cutter ?? '—' }}</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Categorías</dt>
                        <dd class="text-sm text-ink sm:col-span-2">{{ $libro->categorias->isNotEmpty() ? $libro->categorias->pluck('nombre')->join(', ') : '—' }}</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Colecciones</dt>
                        <dd class="text-sm text-ink sm:col-span-2">{{ $libro->colecciones->isNotEmpty() ? $libro->colecciones->pluck('nombre')->join(', ') : '—' }}</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Observaciones</dt>
                        <dd class="text-sm text-ink sm:col-span-2">{{ $libro->observaciones ?? '—' }}</dd>
                    </div>
                </dl>
            </x-panel>

            @if ($puedeVerDisponibilidad)
                @php
                    $mostrarAcciones = ($puedeSolicitar ?? false) || ($puedeRestringir ?? false);
                @endphp
                <x-panel :padded="false" title="Disponibilidad" description="Estado actual de cada ejemplar. La consulta no equivale a la autorización de uso.">
                    <div class="grid grid-cols-1 gap-4 border-b border-line px-6 py-4 sm:grid-cols-3">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wider text-coffee">Ejemplares registrados</p>
                            <p class="mt-1 text-2xl font-serif font-bold text-ink">{{ $libro->ejemplares_count }}</p>
                        </div>
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wider text-coffee">Disponibles ahora</p>
                            <p class="mt-1 text-2xl font-serif font-bold text-success">{{ $ejemplaresDisponibles }}</p>
                        </div>
                        <div class="flex items-end">
                            <p class="text-xs text-muted">Un ejemplar está disponible solo si su estado operativo es ACTIVO, no tiene lectura activa y su última inspección válida no indica daños.</p>
                        </div>
                    </div>

                    @if ($ejemplares->isEmpty())
                        <x-estado-vacio
                            title="Obra sin ejemplares registrados"
                            description="No hay ejemplares físicos asociados a esta obra; por tanto, no existe disponibilidad actual." />
                    @else
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-line text-left text-sm text-ink">
                                <caption class="sr-only">Ejemplares, estado, disponibilidad y restricción de la obra</caption>
                                <thead class="bg-surface-muted text-xs font-bold uppercase text-primary">
                                    <tr>
                                        <th scope="col" class="px-6 py-3">Cota</th>
                                        <th scope="col" class="px-6 py-3">Estado</th>
                                        <th scope="col" class="px-6 py-3">Disponibilidad</th>
                                        <th scope="col" class="px-6 py-3">Restricción</th>
                                        @if ($mostrarAcciones)
                                            <th scope="col" class="px-6 py-3 text-right">Acciones</th>
                                        @endif
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-line">
                                    @foreach ($ejemplares as $ejemplar)
                                        @php
                                            $estaDisponible = $ejemplar->estaDisponibleDesdeInstantanea();
                                            $enSala = $ejemplar->lectura_activa_id !== null;

                                            $estadoConservacion = $ejemplar->estadoConservacion();
                                            $varianteConservacion = match ($estadoConservacion) {
                                                'Bueno' => 'success',
                                                'Dañado' => 'danger',
                                                default => 'neutral',
                                            };

                                            $estado = match (true) {
                                                $ejemplar->estado_operativo !== \App\Models\Ejemplar::ESTADO_ACTIVO => 'No disponible',
                                                $enSala => 'En sala',
                                                ! $estaDisponible => 'No disponible',
                                                default => 'Disponible',
                                            };

                                            $variante = match ($estado) {
                                                'Disponible' => 'success',
                                                'En sala' => 'info',
                                                default => 'neutral',
                                            };
                                        @endphp
                                        <tr class="transition hover:bg-paper">
                                            <td class="px-6 py-3 font-semibold text-ink">{{ $ejemplar->cota }}</td>
                                            <td class="px-6 py-3">
                                                <x-etiqueta-estado :variant="$varianteConservacion" dot>
                                                    {{ $estadoConservacion ?? 'Sin inspección' }}
                                                </x-etiqueta-estado>
                                            </td>
                                            <td class="px-6 py-3">
                                                <x-etiqueta-estado :variant="$variante" dot>{{ $estado }}</x-etiqueta-estado>
                                            </td>
                                            <td class="px-6 py-3">
                                                @if ($ejemplar->es_restringido)
                                                    <x-etiqueta-estado variant="warning">Solo consulta con el Director</x-etiqueta-estado>
                                                @else
                                                    <span class="text-xs text-muted">Consulta ordinaria</span>
                                                @endif
                                            </td>
                                            @if ($mostrarAcciones)
                                                <td class="px-6 py-3 text-right">
                                                    <div class="flex flex-wrap items-center justify-end gap-2">
                                                        @if (($puedeSolicitar ?? false) && $estaDisponible && ! $ejemplar->es_restringido)
                                                            <form method="POST" action="{{ route('solicitudes.solicitar', $libro) }}" class="inline-flex">
                                                                @csrf
                                                                <input type="hidden" name="ejemplar_id" value="{{ $ejemplar->id }}">
                                                                <button type="submit"
                                                                        class="inline-flex items-center justify-center gap-1.5 rounded-md border border-line-strong bg-primary px-2.5 py-1 text-xs font-semibold uppercase tracking-wider text-parchment shadow-sm transition ease-in-out duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 active:bg-primary-active"
                                                                        aria-label="Solicitar la lectura en sala del ejemplar {{ $ejemplar->cota }}">
                                                                    Solicitar
                                                                </button>
                                                            </form>
                                                        @endif
                                                        @if ($puedeRestringir ?? false)
                                                            <x-enlace-accion
                                                                :href="route('ejemplares.restriccion', $ejemplar)"
                                                                variant="edit"
                                                                method="PATCH"
                                                                confirm="{{ $ejemplar->es_restringido ? '¿Quitar la restricción de este ejemplar?' : '¿Marcar este ejemplar como restringido?' }}">
                                                                {{ $ejemplar->es_restringido ? 'Quitar restricción' : 'Restringir' }}
                                                                <x-slot name="form">
                                                                    <input type="hidden" name="es_restringido" value="{{ $ejemplar->es_restringido ? '0' : '1' }}">
                                                                </x-slot>
                                                            </x-enlace-accion>
                                                        @endif
                                                    </div>
                                                </td>
                                            @endif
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
