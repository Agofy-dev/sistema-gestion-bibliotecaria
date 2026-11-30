<x-app-layout>
    <div class="min-h-screen bg-paper py-8 sm:py-10">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">

            <x-page-header
                eyebrow="Infraestructura"
                title="Detalle del Estante"
                description="Información registrada del estante en la biblioteca.">
                <x-slot:breadcrumb>
                    <a href="{{ route('book-cases.index') }}" class="transition hover:text-coffee">Estantes</a>
                    <span aria-hidden="true"> / </span>
                    <span>{{ $case->name }}</span>
                </x-slot:breadcrumb>

                <x-slot:actions>
                    <x-action-link :href="route('book-cases.index')" variant="view">Volver</x-action-link>
                    <a href="{{ route('book-cases.edit', $case) }}"
                        class="inline-flex items-center rounded-md bg-primary px-4 py-2 text-xs font-semibold uppercase tracking-widest text-parchment shadow transition hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2">
                        Editar
                    </a>
                </x-slot:actions>
            </x-page-header>

            <!-- Ficha del Estante -->
            <x-panel :padded="false" :title="$case->name" :description="'Estante #'.$case->id">
                <dl class="divide-y divide-line">
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Nombre</dt>
                        <dd class="text-sm font-semibold text-primary-active sm:col-span-2">{{ $case->name }}</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Código</dt>
                        <dd class="text-sm text-coffee sm:col-span-2">{{ $case->code }}</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Ubicación</dt>
                        <dd class="text-sm text-ink sm:col-span-2">
                            {{ $case->location?->name ?? '—' }}
                            @if($case->location?->trashed())
                                <x-status-badge variant="danger" class="ms-1">Eliminada</x-status-badge>
                            @endif
                        </dd>
                    </div>
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Tipo</dt>
                        <dd class="text-sm text-ink sm:col-span-2">{{ $case->type }}</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Estado</dt>
                        <dd class="sm:col-span-2">
                            @if ($case->status)
                                <x-status-badge variant="success">Activo</x-status-badge>
                            @else
                                <x-status-badge variant="neutral">Inactivo</x-status-badge>
                            @endif
                        </dd>
                    </div>
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Registrado</dt>
                        <dd class="text-sm text-muted sm:col-span-2">{{ $case->created_at?->format('d/m/Y H:i') ?? '—' }}</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Actualizado</dt>
                        <dd class="text-sm text-muted sm:col-span-2">{{ $case->updated_at?->format('d/m/Y H:i') ?? '—' }}</dd>
                    </div>
                </dl>
            </x-panel>

        </div>
    </div>
</x-app-layout>
