<x-app-layout>
    <div class="min-h-screen bg-paper py-8 sm:py-10">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">

            <x-encabezado-pagina
                eyebrow="Acervo y catálogo"
                title="Detalle de la Colección"
                description="Información registrada de la colección bibliográfica.">
                <x-slot name="actions">
                    <a href="{{ route('colecciones-libro.listar') }}"
                       class="inline-flex items-center justify-center rounded-md border border-line-strong bg-parchment px-5 py-2.5 text-xs font-bold uppercase tracking-widest text-coffee shadow-sm transition-colors duration-150 hover:border-coffee hover:bg-surface-muted focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2">
                        Volver
                    </a>
                    <a href="{{ route('colecciones-libro.editar', $coleccion) }}"
                       class="inline-flex items-center justify-center rounded-md bg-primary px-5 py-2.5 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 active:bg-primary-active">
                        Editar
                    </a>
                </x-slot>
            </x-encabezado-pagina>

            <x-panel :padded="false" :title="$coleccion->nombre"
                     :description="'Colección #'.$coleccion->id.' · '.$coleccion->libros_count.' '.($coleccion->libros_count === 1 ? 'libro asociado' : 'libros asociados')">
                <dl class="divide-y divide-line">
                    <div class="grid grid-cols-1 gap-1 px-6 py-4 sm:grid-cols-3 sm:gap-2">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Nombre</dt>
                        <dd class="text-sm font-semibold text-ink sm:col-span-2">{{ $coleccion->nombre }}</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-1 px-6 py-4 sm:grid-cols-3 sm:gap-2">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Descripción</dt>
                        <dd class="text-sm text-ink sm:col-span-2">{{ $coleccion->descripcion ?? '—' }}</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-1 px-6 py-4 sm:grid-cols-3 sm:gap-2">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Tipo</dt>
                        <dd class="text-sm text-ink sm:col-span-2">{{ $coleccion->tipo ?? '—' }}</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-1 px-6 py-4 sm:grid-cols-3 sm:gap-2">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Editorial</dt>
                        <dd class="text-sm text-ink sm:col-span-2">{{ $coleccion->editorial ?? '—' }}</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-1 px-6 py-4 sm:grid-cols-3 sm:gap-2">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Año</dt>
                        <dd class="text-sm text-ink sm:col-span-2">{{ $coleccion->anio ?? '—' }}</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-1 px-6 py-4 sm:grid-cols-3 sm:gap-2">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Registrada</dt>
                        <dd class="text-sm text-muted sm:col-span-2">{{ $coleccion->created_at?->format('d/m/Y H:i') ?? '—' }}</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-1 px-6 py-4 sm:grid-cols-3 sm:gap-2">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Actualizada</dt>
                        <dd class="text-sm text-muted sm:col-span-2">{{ $coleccion->updated_at?->format('d/m/Y H:i') ?? '—' }}</dd>
                    </div>
                </dl>
            </x-panel>

            <x-panel :padded="false" title="Libros asociados" :description="$coleccion->libros_count.' '.($coleccion->libros_count === 1 ? 'libro' : 'libros')">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm text-ink">
                        <thead class="border-b border-line-strong bg-surface-muted text-xs font-bold uppercase tracking-wider text-primary">
                            <tr>
                                <th scope="col" class="whitespace-nowrap px-4 py-3">ID</th>
                                <th scope="col" class="whitespace-nowrap px-4 py-3">Título</th>
                                <th scope="col" class="whitespace-nowrap px-4 py-3">ISBN</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @forelse ($libros as $libro)
                                <tr class="transition-colors duration-150 hover:bg-surface-muted/60">
                                    <td class="px-4 py-3 font-bold text-coffee">
                                        #{{ $libro->id }}
                                    </td>
                                    <td class="px-4 py-3 font-semibold text-ink">
                                        {{ $libro->titulo }}
                                    </td>
                                    <td class="px-4 py-3 text-coffee">
                                        {{ $libro->isbn ?? '—' }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="p-0">
                                        <x-estado-vacio
                                            title="Esta colección aún no tiene libros asociados"
                                            description="Asigne libros a la colección desde el catálogo para verlos reflejados aquí." />
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($libros->hasPages())
                    <x-slot name="footer">
                        {{ $libros->links() }}
                    </x-slot>
                @endif
            </x-panel>

        </div>
    </div>
</x-app-layout>
