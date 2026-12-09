<x-app-layout>
    <div class="min-h-screen bg-paper py-10">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">

            {{-- Encabezado de la página --}}
            <x-encabezado-pagina
                eyebrow="Acervo y catálogo"
                title="Detalle del autor"
                description="Información registrada del autor en la biblioteca.">

                @if (Auth::user()->tienePermiso('gestionar_libros'))
                    @slot('actions')
                        <a href="{{ route('autores.editar', $autor) }}"
                            class="inline-flex items-center rounded-md bg-primary px-5 py-2.5 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-parchment active:bg-primary-active">
                            Editar autor
                        </a>
                    @endslot
                @endif
            </x-encabezado-pagina>

            {{-- Ficha del autor --}}
            <x-panel
                :title="trim($autor->nombre.' '.($autor->apellido ?? ''))"
                :description="'Autor #'.$autor->id"
                :padded="false">
                <dl class="divide-y divide-line">
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Nombre</dt>
                        <dd class="text-sm font-semibold text-primary-active sm:col-span-2">{{ $autor->nombre }}</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Apellido</dt>
                        <dd class="text-sm text-ink sm:col-span-2">{{ $autor->apellido ?? '—' }}</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Fecha de nacimiento</dt>
                        <dd class="text-sm text-ink sm:col-span-2">{{ $autor->fecha_nacimiento?->format('d/m/Y') ?? '—' }}</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Nacionalidad</dt>
                        <dd class="text-sm text-ink sm:col-span-2">{{ $autor->nacionalidad ?? '—' }}</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Registrado</dt>
                        <dd class="text-sm text-muted sm:col-span-2">{{ $autor->created_at?->format('d/m/Y H:i') ?? '—' }}</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Actualizado</dt>
                        <dd class="text-sm text-muted sm:col-span-2">{{ $autor->updated_at?->format('d/m/Y H:i') ?? '—' }}</dd>
                    </div>
                </dl>
            </x-panel>

        </div>
    </div>
</x-app-layout>
