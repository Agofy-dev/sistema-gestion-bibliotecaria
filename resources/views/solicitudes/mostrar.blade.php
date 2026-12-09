<x-app-layout>
    @php
        $varianteEstado = match ($solicitud->estado) {
            \App\Models\SolicitudLectura::ESTADO_EN_REVISION => 'warning',
            \App\Models\SolicitudLectura::ESTADO_APROBADA => 'info',
            \App\Models\SolicitudLectura::ESTADO_ENTREGADA => 'success',
            default => 'danger',
        };
        $modalRechazo = 'rechazar-solicitud-'.$solicitud->id;
    @endphp

    <div class="min-h-screen bg-paper py-8 sm:py-10">
        <div class="mx-auto max-w-6xl space-y-6 px-4 sm:px-6 lg:px-8">

            @if (session('success'))
                <x-alerta type="success" :message="session('success')" />
            @endif

            @if (session('error'))
                <x-alerta type="error" :message="session('error')" />
            @endif

            @if ($errors->any())
                <x-alerta type="error" :message="$errors->first()" />
            @endif

            <x-encabezado-pagina
                eyebrow="Circulación"
                title="Solicitud de lectura en sala"
                :description="'Solicitud #'.$solicitud->id.' · '.($solicitud->lector?->nombre_completo ?? 'Lector eliminado')">
                <x-slot name="actions">
                    <x-etiqueta-estado :variant="$varianteEstado" dot>{{ $solicitud->etiquetaEstado() }}</x-etiqueta-estado>

                    <a href="{{ route('solicitudes.listar') }}"
                       class="inline-flex items-center rounded-md border border-line-strong bg-parchment px-4 py-2 text-xs font-bold uppercase tracking-wider text-coffee shadow-sm transition-colors duration-150 hover:border-coffee hover:bg-surface-muted hover:text-ink focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2">
                        Volver al listado
                    </a>
                </x-slot>
            </x-encabezado-pagina>

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <div class="space-y-6 lg:col-span-2">
                    <x-panel title="Datos de la solicitud" :padded="false">
                        <dl class="divide-y divide-line">
                            <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                                <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Fecha y hora</dt>
                                <dd class="text-sm text-ink sm:col-span-2">{{ $solicitud->created_at?->format('d/m/Y H:i') ?? '—' }}</dd>
                            </div>
                            <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                                <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Nombre y apellido</dt>
                                <dd class="text-sm font-semibold text-ink sm:col-span-2">{{ $solicitud->lector?->nombre_completo ?? '—' }}</dd>
                            </div>
                            <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                                <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Cédula</dt>
                                <dd class="text-sm text-ink sm:col-span-2">{{ $solicitud->lector?->cedula ?? '—' }}</dd>
                            </div>
                            <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                                <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Correo</dt>
                                <dd class="text-sm text-ink sm:col-span-2">{{ $solicitud->lector?->email ?? '—' }}</dd>
                            </div>
                            <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                                <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Título</dt>
                                <dd class="text-sm font-semibold text-ink sm:col-span-2">{{ $solicitud->libro?->titulo ?? 'Libro eliminado' }}</dd>
                            </div>
                            <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                                <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Cota</dt>
                                <dd class="text-sm font-semibold text-ink sm:col-span-2">{{ $solicitud->ejemplar?->cota ?? '—' }}</dd>
                            </div>
                            <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                                <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Estado</dt>
                                <dd class="sm:col-span-2">
                                    <x-etiqueta-estado :variant="$varianteEstado" dot>{{ $solicitud->etiquetaEstado() }}</x-etiqueta-estado>
                                </dd>
                            </div>
                            @if ($solicitud->estaRechazada())
                                <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                                    <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Motivo del rechazo</dt>
                                    <dd class="text-sm font-semibold text-danger sm:col-span-2">{{ $solicitud->motivo_rechazo ?? '—' }}</dd>
                                </div>
                            @endif
                            @if ($solicitud->revisada_en)
                                <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                                    <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Revisada por</dt>
                                    <dd class="text-sm text-ink sm:col-span-2">
                                        {{ $solicitud->revisadoPor?->nombre_completo ?? 'Sistema' }}
                                        <span class="block text-xs font-normal text-muted">{{ $solicitud->revisada_en?->format('d/m/Y H:i') }}</span>
                                    </dd>
                                </div>
                            @endif
                            @if ($solicitud->entregada_en)
                                <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                                    <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Entrega</dt>
                                    <dd class="text-sm text-ink sm:col-span-2">{{ $solicitud->entregada_en?->format('d/m/Y H:i') }}</dd>
                                </div>
                            @endif
                        </dl>
                    </x-panel>
                </div>

                <div class="space-y-6">
                    @if ($esPropia)
                        <x-panel title="Decisión">
                            <p class="rounded-md border border-warning-line bg-warning-soft px-4 py-3 text-xs font-semibold text-warning">
                                Esta solicitud es suya: nadie puede aprobar, rechazar ni entregar su propia solicitud de lectura.
                            </p>
                        </x-panel>
                    @elseif ($solicitud->puedeRevisarse())
                        <x-panel title="Decisión" description="Toda solicitud válida entra en revisión; el Bibliotecario decide.">
                            <div class="space-y-3">
                                <form method="POST" action="{{ route('solicitudes.aprobar', $solicitud) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit"
                                            class="inline-flex w-full items-center justify-center gap-2 rounded-md bg-primary px-4 py-2.5 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 active:bg-primary-active">
                                        Aprobar
                                    </button>
                                </form>

                                <button type="button"
                                        x-data=""
                                        x-on:click.prevent="$dispatch('open-modal', '{{ $modalRechazo }}')"
                                        class="inline-flex w-full items-center justify-center gap-2 rounded-md border border-danger-line bg-danger-soft px-4 py-2.5 text-xs font-bold uppercase tracking-widest text-danger shadow-sm transition-colors duration-150 hover:bg-red-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-danger focus-visible:ring-offset-2">
                                    Rechazar
                                </button>
                            </div>
                        </x-panel>
                    @elseif ($solicitud->estaAprobada())
                        <x-panel title="Entrega" description="Al entregar el ejemplar se registra la lectura en sala del Lector.">
                            <form method="POST" action="{{ route('solicitudes.entregar', $solicitud) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit"
                                        class="inline-flex w-full items-center justify-center gap-2 rounded-md bg-primary px-4 py-2.5 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 active:bg-primary-active">
                                    Entregado
                                </button>
                            </form>
                        </x-panel>
                    @endif

                    @if ($solicitud->lectura_id)
                        <x-panel title="Lectura en sala">
                            <p class="text-sm text-ink">La entrega generó la lectura en sala <strong>#{{ $solicitud->lectura_id }}</strong>.</p>
                            <a href="{{ route('lecturas.mostrar', $solicitud->lectura_id) }}"
                               class="mt-3 inline-flex items-center justify-center rounded-md border border-line-strong bg-parchment px-4 py-2 text-xs font-bold uppercase tracking-widest text-coffee shadow-sm transition-colors duration-150 hover:border-coffee hover:bg-surface-muted focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2">
                                Ver lectura
                            </a>
                        </x-panel>
                    @endif
                </div>
            </div>
        </div>
    </div>

    @if (! $esPropia && $solicitud->puedeRevisarse())
        <x-modal :name="$modalRechazo" maxWidth="lg" title="Rechazar solicitud de lectura">
            <form method="POST" action="{{ route('solicitudes.rechazar', $solicitud) }}" class="p-6">
                @csrf
                @method('PATCH')

                <h2 class="font-serif text-lg font-bold text-ink">Rechazar la solicitud</h2>
                <p class="mt-1 text-sm text-muted">El motivo es obligatorio y el Lector lo verá en Mis solicitudes.</p>

                <div class="mt-4">
                    <x-input-label for="motivo_rechazo" value="Motivo del rechazo *" />
                    <textarea id="motivo_rechazo" name="motivo_rechazo" rows="4" required
                        class="mt-1 block w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm placeholder:text-muted focus:border-coffee focus:ring-2 focus:ring-coffee"
                        placeholder="Ej.: el ejemplar presenta daños o no está disponible en buen estado...">{{ old('motivo_rechazo') }}</textarea>
                    <x-input-error :messages="$errors->get('motivo_rechazo')" class="mt-2" />
                </div>

                <div class="mt-6 flex justify-end gap-2">
                    <button type="button"
                            x-on:click="$dispatch('close')"
                            class="inline-flex items-center justify-center rounded-md border border-line-strong bg-parchment px-4 py-2 text-xs font-bold uppercase tracking-widest text-coffee shadow-sm transition-colors duration-150 hover:border-coffee hover:bg-surface-muted focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2">
                        Cancelar
                    </button>
                    <button type="submit"
                            class="inline-flex items-center justify-center rounded-md bg-red-700 px-4 py-2 text-xs font-bold uppercase tracking-widest text-white shadow-sm transition-colors duration-150 hover:bg-red-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-danger focus-visible:ring-offset-2">
                        Confirmar rechazo
                    </button>
                </div>
            </form>
        </x-modal>
    @endif
</x-app-layout>
