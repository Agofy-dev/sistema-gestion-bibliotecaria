<x-app-layout>
    @php
        $variantesEstado = [
            \App\Models\Ejemplar::ESTADO_ACTIVO => 'success',
            \App\Models\Ejemplar::ESTADO_PERDIDO => 'danger',
            \App\Models\Ejemplar::ESTADO_DE_BAJA => 'neutral',
        ];
    @endphp

    <div class="min-h-screen bg-paper py-8 sm:py-10">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">

            <x-encabezado-pagina
                eyebrow="Acervo y catálogo"
                title="Detalle del Ejemplar"
                description="Información registrada del ejemplar físico.">
                <x-slot name="actions">
                    <a href="{{ route('ejemplares.listar') }}"
                       class="inline-flex items-center justify-center rounded-md border border-line-strong bg-parchment px-5 py-2.5 text-xs font-bold uppercase tracking-widest text-coffee shadow-sm transition-colors duration-150 hover:border-coffee hover:bg-surface-muted focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2">
                        Volver
                    </a>
                    <a href="{{ route('ejemplares.editar', $ejemplar) }}"
                       class="inline-flex items-center justify-center rounded-md bg-primary px-5 py-2.5 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 active:bg-primary-active">
                        Editar
                    </a>
                    @if (Auth::user()->tieneRol('director'))
                        <form method="POST" action="{{ route('ejemplares.restriccion', $ejemplar) }}">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="es_restringido" value="{{ $ejemplar->es_restringido ? '0' : '1' }}">
                            <button type="submit"
                                class="inline-flex items-center justify-center rounded-md border border-line-strong bg-parchment px-5 py-2.5 text-xs font-bold uppercase tracking-widest text-coffee shadow-sm transition-colors duration-150 hover:border-coffee hover:bg-surface-muted focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2">
                                {{ $ejemplar->es_restringido ? 'Quitar restricción' : 'Restringir' }}
                            </button>
                        </form>
                    @endif
                </x-slot>
            </x-encabezado-pagina>

            <x-panel :padded="false" :title="$ejemplar->cota" :description="'Ejemplar #'.$ejemplar->id.' — '.($ejemplar->libro?->titulo ?? '—')">
                <dl class="divide-y divide-line">
                    <div class="grid grid-cols-1 gap-1 px-6 py-4 sm:grid-cols-3 sm:gap-2">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Obra</dt>
                        <dd class="text-sm font-semibold text-ink sm:col-span-2">{{ $ejemplar->libro?->titulo ?? '—' }}</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-1 px-6 py-4 sm:grid-cols-3 sm:gap-2">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Donación de procedencia</dt>
                        <dd class="text-sm text-ink sm:col-span-2">
                            @if ($ejemplar->donacion)
                                <span class="block font-semibold">
                                    @if (Auth::user()->tienePermiso('registrar_donaciones'))
                                        <a href="{{ route('donaciones.mostrar', $ejemplar->donacion) }}" class="text-coffee underline-offset-2 hover:underline">
                                            Donación #{{ $ejemplar->donacion->id }}
                                        </a>
                                    @else
                                        Donación #{{ $ejemplar->donacion->id }}
                                    @endif
                                    · {{ $ejemplar->donacion->donante?->nombre ?? '—' }}
                                </span>
                                <span class="block text-xs text-muted">
                                    {{ $ejemplar->donacion->recibida_en?->format('d/m/Y') }} · {{ $ejemplar->donacion->etiquetaTipo() }}
                                </span>
                            @else
                                —
                            @endif
                        </dd>
                    </div>
                    <div class="grid grid-cols-1 gap-1 px-6 py-4 sm:grid-cols-3 sm:gap-2">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Cota</dt>
                        <dd class="text-sm text-ink sm:col-span-2">{{ $ejemplar->cota }}</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-1 px-6 py-4 sm:grid-cols-3 sm:gap-2">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Restringido</dt>
                        <dd class="sm:col-span-2">
                            <x-etiqueta-estado :variant="$ejemplar->es_restringido ? 'warning' : 'neutral'">
                                {{ $ejemplar->es_restringido ? 'Sí, uso restringido' : 'No' }}
                            </x-etiqueta-estado>
                        </dd>
                    </div>
                    <div class="grid grid-cols-1 gap-1 px-6 py-4 sm:grid-cols-3 sm:gap-2">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Estado operativo</dt>
                        <dd class="sm:col-span-2">
                            <x-etiqueta-estado :variant="$variantesEstado[$ejemplar->estado_operativo] ?? 'neutral'" dot>
                                {{ $ejemplar->estado_operativo }}
                            </x-etiqueta-estado>
                        </dd>
                    </div>
                    <div class="grid grid-cols-1 gap-1 px-6 py-4 sm:grid-cols-3 sm:gap-2">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Disponibilidad</dt>
                        <dd class="sm:col-span-2">
                            <x-etiqueta-estado :variant="$ejemplar->esta_disponible ? 'success' : 'neutral'" dot>
                                {{ $ejemplar->esta_disponible ? 'Disponible' : 'No disponible' }}
                            </x-etiqueta-estado>
                        </dd>
                    </div>
                </dl>
            </x-panel>

        </div>
    </div>
</x-app-layout>
