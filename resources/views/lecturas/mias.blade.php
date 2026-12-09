<x-app-layout>
    @php
        $busqueda = $filtros['search'] ?? '';
        $estadoFiltro = $filtros['estado'] ?? '';
        $hayFiltros = $busqueda !== '' || $estadoFiltro !== '';
    @endphp

    <div class="min-h-screen bg-paper py-8 sm:py-10">
        <div class="mx-auto max-w-5xl space-y-6 px-4 sm:px-6 lg:px-8">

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
                title="Mis lecturas"
                description="Libros entregados en sala con su estado, la reserva de una pausa y la devolución pendiente de inspección.">
                <x-slot name="actions">
                    <a href="{{ route('catalogo.listar') }}"
                       class="inline-flex items-center justify-center rounded-md border border-line-strong bg-parchment px-4 py-2 text-xs font-bold uppercase tracking-widest text-coffee shadow-sm transition-colors duration-150 hover:border-coffee hover:bg-surface-muted focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2">
                        Consultar catálogo
                    </a>
                </x-slot>
            </x-encabezado-pagina>

            <x-panel>
                <form action="{{ route('mis-lecturas.listar') }}" method="GET" class="space-y-3">
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label for="mis-lecturas-search" class="sr-only">Buscar por título o cota</label>
                            <input id="mis-lecturas-search" type="text" name="search" value="{{ $busqueda }}"
                                   placeholder="Buscar por título o cota..."
                                   class="w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm placeholder:text-muted focus:border-coffee focus:ring-coffee" />
                        </div>
                        <div>
                            <label for="mis-lecturas-estado" class="sr-only">Filtrar por estado</label>
                            <select id="mis-lecturas-estado" name="estado"
                                class="w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee">
                                <option value="">Todas mis lecturas</option>
                                @foreach (\App\Models\Lectura::estados() as $valorEstado => $etiquetaEstado)
                                    <option value="{{ $valorEstado }}" @selected($estadoFiltro === $valorEstado)>{{ $etiquetaEstado }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        <button type="submit"
                                class="inline-flex items-center justify-center rounded-md bg-primary px-4 py-2 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 active:bg-primary-active">
                            Filtrar
                        </button>
                        @if ($hayFiltros)
                            <a href="{{ route('mis-lecturas.listar') }}"
                               class="inline-flex items-center justify-center rounded-md border border-line-strong bg-parchment px-4 py-2 text-xs font-bold uppercase tracking-widest text-coffee shadow-sm transition-colors duration-150 hover:border-coffee hover:bg-surface-muted focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2">
                                Limpiar
                            </a>
                        @endif
                    </div>
                </form>
            </x-panel>

            <div class="space-y-4">
                @forelse ($lecturas as $lectura)
                    @php
                        $ejemplar = $lectura->ejemplar;
                        $estadoLectura = $lectura->estado();
                        $varianteEstado = match ($estadoLectura) {
                            \App\Models\Lectura::ESTADO_PAUSADA => 'warning',
                            \App\Models\Lectura::ESTADO_DEVOLUCION_PENDIENTE => 'danger',
                            \App\Models\Lectura::ESTADO_FINALIZADA => 'success',
                            default => 'info',
                        };
                        $reservaVencida = $lectura->estaPausada() && $lectura->reservaVencida();
                        $inspeccion = $lectura->inspeccionValida();
                        $motivo = $lectura->motivo_pausa
                            ? (\App\Models\Lectura::MOTIVOS[$lectura->motivo_pausa] ?? $lectura->motivo_pausa)
                            : null;
                        $modalPausa = 'pausar-lectura-'.$lectura->id;
                        $modalDevolver = 'devolver-lectura-'.$lectura->id;
                    @endphp

                    <article class="rounded-lg border border-line bg-parchment p-6 shadow-sm">
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                            <div class="min-w-0">
                                <h2 class="font-serif text-lg font-bold text-ink">
                                    {{ $ejemplar?->libro?->titulo ?? 'Ejemplar eliminado' }}
                                </h2>
                                <p class="mt-1 text-xs text-muted">
                                    Cota {{ $ejemplar?->cota ?? '—' }}
                                    · Entregada el {{ $lectura->iniciada_en?->format('d/m/Y H:i') ?? '—' }}
                                </p>
                            </div>
                            <div class="flex flex-col items-start gap-1 sm:items-end">
                                <x-etiqueta-estado :variant="$varianteEstado" dot>{{ $lectura->etiquetaEstado() }}</x-etiqueta-estado>

                                @if ($lectura->estaPausada() && $lectura->reserva_vence_en)
                                    <p class="text-xs {{ $reservaVencida ? 'font-bold text-danger' : 'text-muted' }}">
                                        Reserva {{ $reservaVencida ? 'vencida el' : 'hasta el' }}
                                        {{ $lectura->reserva_vence_en->format('d/m/Y H:i') }}
                                    </p>
                                @endif
                            </div>
                        </div>

                        <div class="mt-4 space-y-3">
                            @if ($estadoLectura === \App\Models\Lectura::ESTADO_ACTIVA)
                                <p class="text-sm text-muted">
                                    La lectura está en curso. Puede pausarla para continuar mañana (el ejemplar queda reservado) o devolver el libro al Bibliotecario.
                                </p>
                            @elseif ($estadoLectura === \App\Models\Lectura::ESTADO_PAUSADA && ! $reservaVencida)
                                <p class="rounded-md border border-warning-line bg-warning-soft px-4 py-3 text-xs font-semibold text-warning">
                                    Lectura pausada con «{{ $motivo ?? 'Continuaré mañana' }}». El ejemplar está reservado para usted hasta el
                                    {{ $lectura->reserva_vence_en?->format('d/m/Y H:i') ?? '—' }}. Reanude antes de ese momento.
                                </p>
                            @elseif ($estadoLectura === \App\Models\Lectura::ESTADO_PAUSADA && $reservaVencida)
                                <p class="rounded-md border border-danger-line bg-danger-soft px-4 py-3 text-xs font-semibold text-danger">
                                    La reserva del ejemplar venció el {{ $lectura->reserva_vence_en?->format('d/m/Y H:i') ?? '—' }}.
                                    Debe entregar el ejemplar al Bibliotecario para registrar la devolución; la lectura ya no puede reanudarse.
                                </p>
                            @elseif ($estadoLectura === \App\Models\Lectura::ESTADO_DEVOLUCION_PENDIENTE)
                                <p class="rounded-md border border-info-line bg-info-soft px-4 py-3 text-xs font-semibold text-info">
                                    Devolución pendiente @if ($motivo) · «{{ $motivo }}» @endif Entregue el ejemplar al Bibliotecario;
                                    la lectura se cerrará con su inspección física obligatoria.
                                </p>
                            @elseif ($estadoLectura === \App\Models\Lectura::ESTADO_FINALIZADA)
                                <div class="flex flex-wrap items-center gap-2 text-sm text-muted">
                                    <span>Lectura finalizada el {{ $lectura->finalizada_en?->format('d/m/Y H:i') ?? '—' }}.</span>
                                    @if ($inspeccion)
                                        <x-etiqueta-estado :variant="$inspeccion->resultado === \App\Models\Inspeccion::RESULTADO_CON_DANOS ? 'danger' : 'success'">
                                            {{ $inspeccion->etiquetaResultado() }}
                                        </x-etiqueta-estado>
                                    @endif
                                </div>
                            @endif
                        </div>

                        @if ($estadoLectura === \App\Models\Lectura::ESTADO_ACTIVA || $estadoLectura === \App\Models\Lectura::ESTADO_PAUSADA)
                            <div class="mt-5 flex flex-wrap gap-2">
                                @if ($estadoLectura === \App\Models\Lectura::ESTADO_ACTIVA)
                                    <button type="button"
                                            x-data=""
                                            x-on:click.prevent="$dispatch('open-modal', '{{ $modalPausa }}')"
                                            class="inline-flex items-center justify-center gap-2 rounded-md border border-line-strong bg-parchment px-4 py-2 text-xs font-bold uppercase tracking-widest text-coffee shadow-sm transition-colors duration-150 hover:border-coffee hover:bg-surface-muted focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2">
                                        Pausar lectura
                                    </button>
                                @elseif (! $reservaVencida)
                                    <form method="POST" action="{{ route('mis-lecturas.reanudar', $lectura) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit"
                                                class="inline-flex items-center justify-center gap-2 rounded-md bg-primary px-4 py-2 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 active:bg-primary-active">
                                            Reanudar lectura
                                        </button>
                                    </form>
                                @endif

                                <button type="button"
                                        x-data=""
                                        x-on:click.prevent="$dispatch('open-modal', '{{ $modalDevolver }}')"
                                        class="inline-flex items-center justify-center gap-2 rounded-md border border-danger-line bg-danger-soft px-4 py-2 text-xs font-bold uppercase tracking-widest text-danger shadow-sm transition-colors duration-150 hover:bg-red-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-danger focus-visible:ring-offset-2">
                                    Devolver libro
                                </button>
                            </div>
                        @endif
                    </article>
                @empty
                    <x-panel>
                        <x-estado-vacio
                            title="No tiene lecturas en sala"
                            description="Solicite un ejemplar desde el catálogo y, cuando el Bibliotecario lo entregue, aparecerá aquí.">
                            <x-slot name="action">
                                <a href="{{ route('catalogo.listar') }}"
                                   class="inline-flex items-center justify-center gap-2 rounded-md bg-primary px-4 py-2 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 active:bg-primary-active">
                                    Consultar catálogo
                                </a>
                            </x-slot>
                        </x-estado-vacio>
                    </x-panel>
                @endforelse
            </div>

            @if ($lecturas->isNotEmpty())
                <div class="rounded-lg border border-line bg-parchment px-6 py-4 shadow-sm">
                    {{ $lecturas->links() }}
                </div>
            @endif

            @if ($solicitudesAprobadas->isNotEmpty())
                <x-panel
                    title="Solicitudes aprobadas pendientes de entrega"
                    description="El Bibliotecario aprobó estos ejemplares; la lectura en sala comenzará cuando los entregue."
                    :padded="false">
                    <ul class="divide-y divide-line">
                        @foreach ($solicitudesAprobadas as $solicitud)
                            <li class="flex flex-col gap-1 px-6 py-4 sm:flex-row sm:items-center sm:justify-between">
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold text-ink">{{ $solicitud->libro?->titulo ?? 'Libro eliminado' }}</p>
                                    <p class="text-xs text-muted">Cota {{ $solicitud->ejemplar?->cota ?? '—' }}</p>
                                </div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <x-etiqueta-estado variant="info" dot>Aprobada, pendiente de entrega</x-etiqueta-estado>
                                    @if (Auth::user()->tienePermiso('leer_en_sala'))
                                        <x-enlace-accion :href="route('solicitudes.mia', $solicitud)">Ver solicitud</x-enlace-accion>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </x-panel>
            @endif
        </div>
    </div>

    @foreach ($lecturas as $lectura)
        @php
            $estadoLectura = $lectura->estado();
            $modalPausa = 'pausar-lectura-'.$lectura->id;
            $modalDevolver = 'devolver-lectura-'.$lectura->id;
        @endphp

        @if ($estadoLectura === \App\Models\Lectura::ESTADO_ACTIVA)
            <x-modal :name="$modalPausa" maxWidth="lg" title="Pausar lectura">
                <form method="POST" action="{{ route('mis-lecturas.pausar', $lectura) }}" class="p-6">
                    @csrf
                    @method('PATCH')

                    <h2 class="font-serif text-lg font-bold text-ink">Pausar la lectura</h2>
                    <p class="mt-1 text-sm text-muted">
                        «Continuaré mañana» reserva el ejemplar para usted. Los otros motivos dejan la devolución pendiente
                        de la inspección del Bibliotecario.
                    </p>

                    <fieldset class="mt-4 space-y-3">
                        <legend class="text-xs font-bold uppercase tracking-wider text-coffee">Motivo de la pausa *</legend>

                        @foreach (\App\Models\Lectura::MOTIVOS as $valorMotivo => $etiquetaMotivo)
                            @php
                                $idMotivo = 'motivo_'.$lectura->id.'_'.$valorMotivo;
                            @endphp
                            <label for="{{ $idMotivo }}"
                                   class="flex cursor-pointer items-start gap-3 rounded-md border border-line-strong bg-parchment px-4 py-3 transition-colors duration-150 hover:border-coffee hover:bg-surface-muted">
                                <input id="{{ $idMotivo }}" type="radio" name="motivo_pausa" value="{{ $valorMotivo }}"
                                       @checked(old('motivo_pausa', \App\Models\Lectura::MOTIVO_CONTINUARE_MANANA) === $valorMotivo)
                                       class="mt-0.5 border-line-strong text-coffee focus:ring-coffee" />
                                <span class="min-w-0">
                                    <span class="block text-sm font-semibold text-ink">{{ $etiquetaMotivo }}</span>
                                    <span class="block text-xs text-muted">
                                        @if ($valorMotivo === \App\Models\Lectura::MOTIVO_CONTINUARE_MANANA)
                                            Reserva el ejemplar hasta las 4:00 p. m. del siguiente día hábil.
                                        @else
                                            Deja la devolución pendiente; entregue el ejemplar al Bibliotecario.
                                        @endif
                                    </span>
                                </span>
                            </label>
                        @endforeach

                        <x-input-error :messages="$errors->get('motivo_pausa')" class="mt-2" />
                    </fieldset>

                    <div class="mt-6 flex justify-end gap-2">
                        <button type="button"
                                x-on:click="$dispatch('close')"
                                class="inline-flex items-center justify-center rounded-md border border-line-strong bg-parchment px-4 py-2 text-xs font-bold uppercase tracking-widest text-coffee shadow-sm transition-colors duration-150 hover:border-coffee hover:bg-surface-muted focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2">
                            Cancelar
                        </button>
                        <button type="submit"
                                class="inline-flex items-center justify-center rounded-md bg-primary px-4 py-2 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 active:bg-primary-active">
                            Confirmar pausa
                        </button>
                    </div>
                </form>
            </x-modal>
        @endif

        @if ($estadoLectura === \App\Models\Lectura::ESTADO_ACTIVA || $estadoLectura === \App\Models\Lectura::ESTADO_PAUSADA)
            <x-modal :name="$modalDevolver" maxWidth="lg" title="Devolver libro">
                <form method="POST" action="{{ route('mis-lecturas.devolver', $lectura) }}" class="p-6">
                    @csrf
                    @method('PATCH')

                    <h2 class="font-serif text-lg font-bold text-ink">Devolver el libro</h2>
                    <p class="mt-1 text-sm text-muted">
                        Entregue el ejemplar al Bibliotecario en el mostrador. Él confirmará la devolución con la inspección
                        física obligatoria y el ejemplar volverá a estar disponible según su estado.
                    </p>

                    <div class="mt-6 flex justify-end gap-2">
                        <button type="button"
                                x-on:click="$dispatch('close')"
                                class="inline-flex items-center justify-center rounded-md border border-line-strong bg-parchment px-4 py-2 text-xs font-bold uppercase tracking-widest text-coffee shadow-sm transition-colors duration-150 hover:border-coffee hover:bg-surface-muted focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2">
                            Cancelar
                        </button>
                        <button type="submit"
                                class="inline-flex items-center justify-center rounded-md bg-red-700 px-4 py-2 text-xs font-bold uppercase tracking-widest text-white shadow-sm transition-colors duration-150 hover:bg-red-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-danger focus-visible:ring-offset-2">
                            Confirmar devolución
                        </button>
                    </div>
                </form>
            </x-modal>
        @endif
    @endforeach
</x-app-layout>
