<x-app-layout>
    @php
        $sanction = $incident->sanction;
        $statusVariant = match ($incident->status) {
            \App\Models\Incident::STATUS_SANCIONADA => 'danger',
            \App\Models\Incident::STATUS_SIN_SANCION => 'success',
            default => 'warning',
        };
    @endphp

    <div class="min-h-screen bg-paper py-8 sm:py-10">
        <div class="mx-auto max-w-5xl space-y-6 px-4 sm:px-6 lg:px-8">

            @if (session('success'))
                <x-alert type="success" :message="session('success')" />
            @endif

            @if (session('error'))
                <x-alert type="error" :message="session('error')" />
            @endif

            <x-page-header
                eyebrow="Circulación"
                title="Detalle de la incidencia"
                description="{{ $incident->reader?->full_name ?? 'Lector' }} · {{ $incident->occurred_at?->format('d/m/Y H:i') }}">
                <x-slot name="breadcrumb">
                    <a href="{{ route('incidents.index') }}" class="hover:text-coffee">← Volver a incidencias</a>
                </x-slot>
                <x-slot name="actions">
                    <x-status-badge :variant="$statusVariant" dot>{{ $incident->statusLabel() }}</x-status-badge>
                    @if ($incident->isPending() && $sanction === null)
                        <x-action-link :href="route('incidents.dismiss', $incident)" variant="edit"
                            method="PATCH" confirm="¿Cerrar esta incidencia sin sanción? La decisión queda registrada.">
                            Cerrar sin sanción
                        </x-action-link>
                    @endif
                </x-slot>
            </x-page-header>

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <div class="space-y-6 lg:col-span-2">
                    <x-panel title="Hecho registrado">
                        <dl class="space-y-4 text-sm">
                            <div>
                                <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Descripción</dt>
                                <dd class="mt-1 whitespace-pre-line text-ink">{{ $incident->description }}</dd>
                            </div>
                            @if (filled($incident->observations))
                                <div>
                                    <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Observaciones</dt>
                                    <dd class="mt-1 whitespace-pre-line text-ink">{{ $incident->observations }}</dd>
                                </div>
                            @endif
                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div>
                                    <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Fecha del hecho</dt>
                                    <dd class="mt-1 text-ink">{{ $incident->occurred_at?->format('d/m/Y H:i') ?? '—' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Registrada por</dt>
                                    <dd class="mt-1 text-ink">{{ $incident->registeredBy?->full_name ?? '—' }}</dd>
                                </div>
                            </div>
                        </dl>
                    </x-panel>

                    <x-panel title="Vínculo con la circulación">
                        @if ($incident->reading === null && $incident->bookCopy === null)
                            <p class="text-sm text-muted">La incidencia no está vinculada a una lectura ni a un ejemplar.</p>
                        @else
                            <dl class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
                                <div>
                                    <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Lectura</dt>
                                    <dd class="mt-1 text-ink">
                                        @if ($incident->reading)
                                            #{{ $incident->reading->id }} ·
                                            {{ $incident->reading->started_at?->format('d/m/Y H:i') }}
                                        @else
                                            —
                                        @endif
                                    </dd>
                                </div>
                                <div>
                                    <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Ejemplar</dt>
                                    <dd class="mt-1 text-ink">
                                        @if ($incident->bookCopy)
                                            {{ $incident->bookCopy->book?->title ?? 'Ejemplar' }}
                                            · {{ $incident->bookCopy->barcode }}
                                        @else
                                            —
                                        @endif
                                    </dd>
                                </div>
                            </dl>
                        @endif
                    </x-panel>
                </div>

                <div class="space-y-6">
                    <x-panel title="Lector involucrado">
                        <p class="text-sm font-semibold text-ink">{{ $incident->reader?->full_name ?? '—' }}</p>
                        <p class="mt-1 text-sm text-muted">{{ $incident->reader?->identification_number ?? '—' }}</p>
                        @if ($incident->reader)
                            <div class="mt-4">
                                <x-action-link :href="route('users.index')">Ver usuarios</x-action-link>
                            </div>
                        @endif
                    </x-panel>

                    @if ($sanction !== null)
                        <x-panel title="Sanción aplicada">
                            <dl class="space-y-3 text-sm">
                                <div>
                                    <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Medida</dt>
                                    <dd class="mt-1 text-ink">{{ $sanction->measureLabel() }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Estado</dt>
                                    <dd class="mt-1"><x-status-badge :variant="$sanction->isActive() ? 'danger' : 'neutral'" dot>{{ $sanction->statusLabel() }}</x-status-badge></dd>
                                </div>
                            </dl>
                            <div class="mt-4">
                                <x-action-link :href="route('sanctions.show', $sanction)">Ver sanción</x-action-link>
                            </div>
                        </x-panel>
                    @elseif ($incident->isPending())
                        <x-panel title="Registrar sanción" description="La medida aplicada es la que define la regla seleccionada.">
                            @if (\Illuminate\Support\Facades\Route::has('sanctions.store') && $sanctionRules->isNotEmpty())
                                <form action="{{ route('sanctions.store') }}" method="POST" class="space-y-4">
                                    @csrf
                                    <input type="hidden" name="incident_id" value="{{ $incident->id }}">

                                    <div>
                                        <x-input-label for="sanction_rule_id" value="Regla aplicable" />
                                        <select id="sanction_rule_id" name="sanction_rule_id" required
                                            class="mt-1 block w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee">
                                            <option value="">Seleccione una regla…</option>
                                            @foreach ($sanctionRules as $rule)
                                                <option value="{{ $rule->id }}" @selected(old('sanction_rule_id') == $rule->id)>
                                                    {{ $rule->conduct }} · {{ $rule->severityLabel() }} · {{ $rule->measureLabel() }}
                                                </option>
                                            @endforeach
                                        </select>
                                        <x-input-error :messages="$errors->get('sanction_rule_id')" class="mt-2" />
                                    </div>

                                    <button type="submit"
                                            class="inline-flex w-full items-center justify-center rounded-md bg-primary px-4 py-2.5 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 active:bg-primary-active">
                                        Aplicar sanción
                                    </button>
                                </form>
                            @else
                                <p class="text-sm text-muted">
                                    No hay reglas activas disponibles para sancionar este hecho.
                                </p>
                            @endif
                        </x-panel>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
