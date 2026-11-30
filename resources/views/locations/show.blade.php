<x-app-layout>
    <div class="min-h-screen bg-paper py-8 sm:py-10">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">

            <x-page-header
                eyebrow="Infraestructura"
                title="Detalle de la Ubicación"
                description="Información registrada de la ubicación en la biblioteca.">
                <x-slot:breadcrumb>
                    <a href="{{ route('locations.index') }}" class="transition hover:text-coffee">Ubicaciones</a>
                    <span aria-hidden="true"> / </span>
                    <span>{{ $location->name }}</span>
                </x-slot:breadcrumb>

                <x-slot:actions>
                    <x-action-link :href="route('locations.index')" variant="view">Volver</x-action-link>
                    <a href="{{ route('locations.edit', $location) }}"
                        class="inline-flex items-center rounded-md bg-primary px-4 py-2 text-xs font-semibold uppercase tracking-widest text-parchment shadow transition hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2">
                        Editar
                    </a>
                </x-slot:actions>
            </x-page-header>

            <!-- Ficha de la Ubicación -->
            <x-panel :padded="false" :title="$location->name" :description="'Ubicación #'.$location->id">
                <dl class="divide-y divide-line">
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Nombre</dt>
                        <dd class="text-sm font-semibold text-primary-active sm:col-span-2">{{ $location->name }}</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Código</dt>
                        <dd class="text-sm text-coffee sm:col-span-2">{{ $location->code }}</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Estado</dt>
                        <dd class="sm:col-span-2">
                            @if ($location->status)
                                <x-status-badge variant="success">Activo</x-status-badge>
                            @else
                                <x-status-badge variant="neutral">Inactivo</x-status-badge>
                            @endif
                        </dd>
                    </div>
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Registrada</dt>
                        <dd class="text-sm text-muted sm:col-span-2">{{ $location->created_at?->format('d/m/Y H:i') ?? '—' }}</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Actualizada</dt>
                        <dd class="text-sm text-muted sm:col-span-2">{{ $location->updated_at?->format('d/m/Y H:i') ?? '—' }}</dd>
                    </div>
                </dl>
            </x-panel>

        </div>
    </div>
</x-app-layout>
