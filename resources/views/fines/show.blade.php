<x-app-layout>
    @php
        $tipoLabel = match ($fine->tipo) {
            'MONETARIA' => 'Monetaria',
            'SUSPENSION_TEMPORAL' => 'Suspensión temporal',
            'SUSPENSION_PERMANENTE' => 'Suspensión permanente',
            default => ucfirst(strtolower($fine->tipo)),
        };

        $statusLabel = match ($fine->status) {
            'PENDIENTE' => 'Pendiente',
            'ACTIVA' => 'Activa',
            'PAGADA' => 'Pagada',
            'CONDONADA' => 'Condonada',
            'CUMPLIDA' => 'Cumplida',
            default => ucfirst(strtolower($fine->status)),
        };
    @endphp

    <div class="min-h-screen bg-paper py-8 sm:py-10">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">

            <x-page-header
                eyebrow="Circulación"
                title="Detalle de la Sanción"
                description="Ficha #{{ $fine->id }} — {{ $tipoLabel }} — {{ $statusLabel }}">
                <x-slot:breadcrumb>
                    <a href="{{ route('fines.index') }}" class="transition hover:text-coffee">Sanciones</a>
                    <span aria-hidden="true"> / </span>
                    <span>#{{ $fine->id }}</span>
                </x-slot:breadcrumb>

                <x-slot:actions>
                    <x-action-link :href="route('fines.index')" variant="view">Volver</x-action-link>
                    <a href="{{ route('fines.edit', $fine) }}"
                        class="inline-flex items-center rounded-md bg-primary px-4 py-2 text-xs font-semibold uppercase tracking-widest text-parchment shadow transition hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2">
                        Editar
                    </a>
                </x-slot:actions>
            </x-page-header>

            @if (session('success'))
                <x-alert type="success" :message="session('success')" />
            @endif

            @if (session('error'))
                <x-alert type="error" :message="session('error')" />
            @endif

            <x-panel :padded="false" :title="$fine->motivo" :description="'Registrada '.($fine->created_at?->format('d/m/Y H:i') ?? '—').' por '.($fine->creator?->name ?? 'Sistema')">
                <dl class="divide-y divide-line">
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Usuario</dt>
                        <dd class="text-sm text-ink sm:col-span-2">{{ $fine->user?->name ?? '—' }} ({{ $fine->user?->cedula ?? '—' }})</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Tipo</dt>
                        <dd class="text-sm text-ink sm:col-span-2">
                            @if($fine->tipo === 'MONETARIA')
                                <x-status-badge variant="info">Monetaria</x-status-badge>
                            @elseif($fine->tipo === 'SUSPENSION_TEMPORAL')
                                <x-status-badge variant="warning">Suspensión temporal</x-status-badge>
                            @else
                                <x-status-badge variant="danger">Suspensión permanente</x-status-badge>
                            @endif
                        </dd>
                    </div>
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Estado</dt>
                        <dd class="sm:col-span-2">
                            @if($fine->status === 'PENDIENTE')
                                <x-status-badge variant="warning">Pendiente</x-status-badge>
                            @elseif($fine->status === 'ACTIVA')
                                <x-status-badge variant="warning">Activa</x-status-badge>
                            @elseif($fine->status === 'PAGADA')
                                <x-status-badge variant="success">Pagada</x-status-badge>
                            @elseif($fine->status === 'CONDONADA')
                                <x-status-badge variant="info">Condonada</x-status-badge>
                            @elseif($fine->status === 'CUMPLIDA')
                                <x-status-badge variant="success">Cumplida</x-status-badge>
                            @else
                                <x-status-badge variant="neutral">{{ ucfirst(strtolower($fine->status)) }}</x-status-badge>
                            @endif
                        </dd>
                    </div>
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Monto</dt>
                        <dd class="text-sm text-ink sm:col-span-2">@if($fine->monto) Bs. {{ number_format((float)$fine->monto,2,',','.') }} @else — @endif</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Ejemplar</dt>
                        <dd class="text-sm text-ink sm:col-span-2">{{ $fine->bookCopy?->barcode ?? '—' }} / {{ $fine->bookCopy?->cota ?? '—' }} @if($fine->bookCopy) <a href="{{ route('book-copies.show', $fine->bookCopy) }}" class="font-semibold text-coffee underline transition hover:no-underline">Ver</a> @endif</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Transacción</dt>
                        <dd class="text-sm text-ink sm:col-span-2">{{ $fine->transaction?->code ?? '—' }} @if($fine->transaction) <a href="{{ route('transactions.show', $fine->transaction) }}" class="font-semibold text-coffee underline transition hover:no-underline">Ver</a> @endif</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Suspensión hasta</dt>
                        <dd class="text-sm text-muted sm:col-span-2">{{ $fine->suspension_hasta?->format('d/m/Y') ?? '—' }} @if($fine->dias_suspension) ({{ $fine->dias_suspension }} días) @endif</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                        <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Pagada</dt>
                        <dd class="text-sm text-ink sm:col-span-2">{{ $fine->pagada ? 'Sí' : 'No' }} @if($fine->fecha_pago) — {{ $fine->fecha_pago->format('d/m/Y') }} @endif</dd>
                    </div>
                </dl>
            </x-panel>

            @if(!in_array($fine->status, ['PAGADA','CONDONADA','CUMPLIDA']))
                <x-panel :padded="false" class="flex flex-wrap justify-end gap-3 p-4">
                    <form action="{{ route('fines.pay', $fine) }}" method="POST" onsubmit="return confirm('¿Confirmar pago?')">
                        @csrf
                        <button type="submit" class="rounded-md bg-emerald-800 px-5 py-2.5 text-xs font-semibold uppercase tracking-widest text-parchment shadow transition hover:bg-emerald-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-800 focus-visible:ring-offset-2">Pagar</button>
                    </form>
                    <form action="{{ route('fines.waive', $fine) }}" method="POST" onsubmit="return confirm('¿Confirmar condonación?')">
                        @csrf
                        <button type="submit" class="rounded-md bg-coffee px-5 py-2.5 text-xs font-semibold uppercase tracking-widest text-parchment shadow transition hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2">Condonar</button>
                    </form>
                </x-panel>
            @endif
        </div>
    </div>
</x-app-layout>
