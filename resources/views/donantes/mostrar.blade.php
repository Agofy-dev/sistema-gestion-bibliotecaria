<x-app-layout>
    @php
        $types = \App\Models\Donante::tipos();
    @endphp

    <div class="min-h-screen bg-paper py-8 sm:py-10">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">

            <x-encabezado-pagina
                eyebrow="Administración"
                title="Detalle del Donante"
                description="Información registrada del donante en la biblioteca.">

                <x-slot:actions>
                    <a href="{{ route('donantes.editar', $donante) }}"
                        class="inline-flex items-center rounded-md bg-primary px-5 py-2.5 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-parchment active:bg-primary-active">
                        Editar Donante
                    </a>
                </x-slot:actions>
            </x-encabezado-pagina>

            <x-panel
                :title="$donante->nombre"
                :description="'Donante #'.$donante->id"
                :padded="false">
                <dl class="divide-y divide-line">
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Nombre o razón social</dt>
                        <dd class="text-sm font-semibold text-ink sm:col-span-2">{{ $donante->nombre }}</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Tipo de donante</dt>
                        <dd class="sm:col-span-2">
                            <x-etiqueta-estado :variant="$donante->tipo_donante === \App\Models\Donante::TIPO_PERSONA_JURIDICA ? 'info' : 'neutral'">
                                {{ $types[$donante->tipo_donante] ?? $donante->tipo_donante }}
                            </x-etiqueta-estado>
                        </dd>
                    </div>
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Teléfono</dt>
                        <dd class="text-sm text-ink sm:col-span-2">{{ $donante->telefono ?: '—' }}</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Correo electrónico</dt>
                        <dd class="text-sm text-ink sm:col-span-2">{{ $donante->correo ?: '—' }}</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Registrado</dt>
                        <dd class="text-sm text-muted sm:col-span-2">{{ $donante->created_at?->format('d/m/Y H:i') ?? '—' }}</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Actualizado</dt>
                        <dd class="text-sm text-muted sm:col-span-2">{{ $donante->updated_at?->format('d/m/Y H:i') ?? '—' }}</dd>
                    </div>
                </dl>
            </x-panel>

        </div>
    </div>
</x-app-layout>
