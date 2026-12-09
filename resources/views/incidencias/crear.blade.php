<x-app-layout>
    <div class="min-h-screen bg-paper py-8 sm:py-10">
        <div class="mx-auto max-w-4xl space-y-6 px-4 sm:px-6 lg:px-8">

            <x-encabezado-pagina
                eyebrow="Circulación"
                title="Registrar incidencia"
                description="Documente el hecho y el lector involucrado. La sanción, si corresponde, se decide después.">
                <x-slot name="breadcrumb">
                    <a href="{{ route('incidencias.listar') }}" class="hover:text-coffee">← Volver a incidencias</a>
                </x-slot>
            </x-encabezado-pagina>

            @if ($errors->any())
                <x-alerta type="error" message="Revise los datos del formulario antes de continuar." />
            @endif

            <x-panel title="Buscar lector, lectura o ejemplar"
                     description="Cada búsqueda filtra su selector (máximo 50 coincidencias). El lector se busca por nombre o cédula; la lectura y el ejemplar por lector, título o cota.">
                <form action="{{ route('incidencias.crear') }}" method="GET" class="space-y-4">
                    <div>
                        <x-input-label for="busqueda_lector" value="Lector (nombre o cédula)" />
                        <div class="mt-1 flex flex-wrap gap-2">
                            <x-text-input id="busqueda_lector" name="busqueda_lector" type="text"
                                :value="$busquedaLector" class="block w-full flex-1 sm:max-w-sm"
                                placeholder="Ej. Pérez o V-12345678" />
                            <button type="submit"
                                    class="inline-flex items-center justify-center rounded-md bg-primary px-4 py-2 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 active:bg-primary-active">
                                Buscar
                            </button>
                        </div>
                    </div>

                    <div>
                        <x-input-label for="busqueda_lectura" value="Lectura (lector, título o cota)" />
                        <div class="mt-1 flex flex-wrap gap-2">
                            <x-text-input id="busqueda_lectura" name="busqueda_lectura" type="text"
                                :value="$busquedaLectura" class="block w-full flex-1 sm:max-w-sm"
                                placeholder="Ej. García o Cien años" />
                            <button type="submit"
                                    class="inline-flex items-center justify-center rounded-md bg-primary px-4 py-2 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 active:bg-primary-active">
                                Buscar
                            </button>
                        </div>
                    </div>

                    <div>
                        <x-input-label for="busqueda_ejemplar" value="Ejemplar (título, ISBN o cota)" />
                        <div class="mt-1 flex flex-wrap gap-2">
                            <x-text-input id="busqueda_ejemplar" name="busqueda_ejemplar" type="text"
                                :value="$busquedaEjemplar" class="block w-full flex-1 sm:max-w-sm"
                                placeholder="Ej. Cien años o 978-..." />
                            <button type="submit"
                                    class="inline-flex items-center justify-center rounded-md bg-primary px-4 py-2 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 active:bg-primary-active">
                                Buscar
                            </button>
                        </div>
                    </div>

                    @if ($busquedaLector !== '' || $busquedaLectura !== '' || $busquedaEjemplar !== '')
                        <div class="flex flex-wrap items-center justify-between gap-2 border-t border-line pt-3">
                            <p class="text-xs text-muted">
                                Búsqueda activa:
                                @if ($busquedaLector !== '')
                                    lector «{{ $busquedaLector }}»
                                @endif
                                @if ($busquedaLectura !== '')
                                    lectura «{{ $busquedaLectura }}»
                                @endif
                                @if ($busquedaEjemplar !== '')
                                    ejemplar «{{ $busquedaEjemplar }}»
                                @endif
                            </p>
                            <a href="{{ route('incidencias.crear') }}"
                               class="inline-flex items-center justify-center rounded-md border border-line-strong bg-parchment px-4 py-2 text-xs font-bold uppercase tracking-widest text-coffee shadow-sm transition-colors duration-150 hover:border-coffee hover:bg-surface-muted focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2">
                                Limpiar
                            </a>
                        </div>
                    @endif
                </form>
            </x-panel>

            @include('incidencias.parciales._formulario')
        </div>
    </div>
</x-app-layout>
