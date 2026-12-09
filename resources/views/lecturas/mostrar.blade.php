<x-app-layout>
    @php
        $ejemplar = $lectura->ejemplar;
        $gestionaDevoluciones = Auth::user()->tienePermiso('gestionar_devoluciones');
        $esDirector = Auth::user()->tieneRol('director');
        $bloqueadoPorRestriccion = (bool) $ejemplar?->es_restringido && ! $esDirector;
        $condicion = $ejemplar?->condicion_fisica;
        $etiquetaCondicion = $condicion !== null
            ? (\App\Models\Inspeccion::RESULTADOS[$condicion] ?? $condicion)
            : 'Sin inspecciones';
        $ejemplarDisponible = $ejemplar?->esta_disponible ?? false;
        $ejemplarEnUso = $ejemplar?->tieneLecturaActiva() ?? false;
        $estadoLectura = $lectura->estado();
        $varianteEstadoLectura = match ($estadoLectura) {
            \App\Models\Lectura::ESTADO_PAUSADA => 'warning',
            \App\Models\Lectura::ESTADO_DEVOLUCION_PENDIENTE => 'danger',
            \App\Models\Lectura::ESTADO_FINALIZADA => 'success',
            default => 'info',
        };
        $reservaVencida = $lectura->estaPausada() && $lectura->reservaVencida();
        $motivoPausa = $lectura->motivo_pausa
            ? (\App\Models\Lectura::MOTIVOS[$lectura->motivo_pausa] ?? $lectura->motivo_pausa)
            : null;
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
                title="Detalle de la lectura"
                :description="'Lectura #'.$lectura->id.' · '.($lectura->lector?->nombre_completo ?? 'Lector eliminado')">
                <x-slot name="actions">
                    <x-etiqueta-estado :variant="$varianteEstadoLectura" dot>{{ $lectura->etiquetaEstado() }}</x-etiqueta-estado>

                    @if ($ejemplar?->es_restringido)
                        <x-etiqueta-estado variant="warning">Restringido</x-etiqueta-estado>
                    @endif

                    <a href="{{ route('lecturas.listar') }}"
                       class="inline-flex items-center rounded-md border border-line-strong bg-parchment px-4 py-2 text-xs font-bold uppercase tracking-wider text-coffee shadow-sm transition-colors duration-150 hover:border-coffee hover:bg-surface-muted hover:text-ink focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2">
                        Volver al listado
                    </a>
                </x-slot>
            </x-encabezado-pagina>

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <div class="space-y-6 lg:col-span-2">
                    <x-panel title="Datos de la lectura" :padded="false">
                        <dl class="divide-y divide-line">
                            <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                                <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Lector</dt>
                                <dd class="text-sm font-semibold text-ink sm:col-span-2">
                                    {{ $lectura->lector?->nombre_completo ?? '—' }}
                                    <span class="block text-xs font-normal text-muted">
                                        {{ $lectura->lector?->cedula ?? '—' }}
                                    </span>
                                </dd>
                            </div>
                            <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                                <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Ejemplar</dt>
                                <dd class="text-sm font-semibold text-ink sm:col-span-2">
                                    {{ $ejemplar?->libro?->titulo ?? 'Ejemplar eliminado' }}
                                    <span class="block text-xs font-normal text-muted">
                                        Cota {{ $ejemplar?->cota ?? '—' }}
                                    </span>
                                </dd>
                            </div>
                            <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                                <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Registrada por</dt>
                                <dd class="text-sm text-ink sm:col-span-2">{{ $lectura->registradoPor?->nombre_completo ?? '—' }}</dd>
                            </div>
                            <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                                <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Inicio</dt>
                                <dd class="text-sm text-ink sm:col-span-2">{{ $lectura->iniciada_en?->format('d/m/Y H:i') ?? '—' }}</dd>
                            </div>
                            <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                                <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Finalización</dt>
                                <dd class="text-sm text-ink sm:col-span-2">{{ $lectura->finalizada_en?->format('d/m/Y H:i') ?? 'Aún activa' }}</dd>
                            </div>
                            <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                                <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Condición física</dt>
                                <dd class="text-sm text-ink sm:col-span-2">
                                    <x-etiqueta-estado :variant="$condicion === \App\Models\Inspeccion::RESULTADO_CON_DANOS ? 'danger' : ($condicion === null ? 'neutral' : 'success')">
                                        {{ $etiquetaCondicion }}
                                    </x-etiqueta-estado>
                                </dd>
                            </div>
                        </dl>
                    </x-panel>

                    <x-panel
                        title="Cronología de inspecciones"
                        description="La inspección válida es la que ninguna corrección posterior reemplaza.">
                        @if ($lectura->inspecciones->isEmpty())
                            <x-estado-vacio
                                title="Sin inspecciones registradas"
                                description="La lectura sigue activa o su cierre no dejó inspección. Finalice la lectura para registrar la devolución física." />
                        @else
                            <ol class="relative space-y-6 border-l border-line pl-6">
                                @foreach ($lectura->inspecciones as $inspeccion)
                                    <li class="relative">
                                        <span class="absolute -left-2 top-1.5 h-3 w-3 rounded-full border border-line-strong bg-coffee ring-4 ring-parchment" aria-hidden="true"></span>

                                        <div class="flex flex-wrap items-center gap-2">
                                            <x-etiqueta-estado :variant="$inspeccion->resultado === \App\Models\Inspeccion::RESULTADO_CON_DANOS ? 'danger' : 'success'">
                                                {{ $inspeccion->etiquetaResultado() }}
                                            </x-etiqueta-estado>

                                            @if ($inspeccion->esCorreccion())
                                                <x-etiqueta-estado variant="info">Corrección de #{{ $inspeccion->corrige_inspeccion_id }}</x-etiqueta-estado>
                                            @else
                                                <x-etiqueta-estado variant="neutral">Original</x-etiqueta-estado>
                                            @endif

                                            @if ($inspeccion->esValida())
                                                <x-etiqueta-estado variant="success" dot>Válida</x-etiqueta-estado>
                                            @endif
                                        </div>

                                        <p class="mt-2 text-xs font-semibold uppercase tracking-wide text-muted">
                                            {{ $inspeccion->inspeccionadoPor?->nombre_completo ?? 'Inspector eliminado' }}
                                            · {{ $inspeccion->inspeccionada_en?->format('d/m/Y H:i') }}
                                        </p>

                                        @if ($inspeccion->observaciones)
                                            <p class="mt-2 whitespace-pre-line text-sm text-ink">{{ $inspeccion->observaciones }}</p>
                                        @endif
                                    </li>
                                @endforeach
                            </ol>
                        @endif
                    </x-panel>
                </div>

                <div class="space-y-6">
                    @if ($estadoLectura === \App\Models\Lectura::ESTADO_PAUSADA)
                        <x-panel title="Pausa y reserva">
                            <p class="text-sm text-ink">
                                Motivo: <strong>{{ $motivoPausa ?? 'Continuaré mañana' }}</strong>
                            </p>
                            <p class="mt-2 text-sm {{ $reservaVencida ? 'font-semibold text-danger' : 'text-muted' }}">
                                @if ($reservaVencida)
                                    La reserva venció el {{ $lectura->reserva_vence_en?->format('d/m/Y H:i') ?? '—' }}.
                                    El Lector debe entregar el ejemplar; la lectura ya no puede reanudarse.
                                @else
                                    El ejemplar está reservado para el Lector hasta el
                                    {{ $lectura->reserva_vence_en?->format('d/m/Y H:i') ?? '—' }}.
                                @endif
                            </p>
                        </x-panel>
                    @elseif ($estadoLectura === \App\Models\Lectura::ESTADO_DEVOLUCION_PENDIENTE)
                        <x-panel title="Devolución pendiente">
                            <p class="rounded-md border border-info-line bg-info-soft px-4 py-3 text-xs font-semibold text-info">
                                El Lector solicitó la devolución @if ($motivoPausa) · «{{ $motivoPausa }}» @endif Confirme la entrega con la inspección física obligatoria.
                            </p>
                        </x-panel>
                    @endif

                    <x-panel title="Estado del ejemplar">
                        <dl class="space-y-4 text-sm">
                            <div>
                                <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Disponibilidad</dt>
                                <dd class="mt-1">
                                    @if ($ejemplarDisponible)
                                        <x-etiqueta-estado variant="success" dot>Disponible</x-etiqueta-estado>
                                    @elseif ($ejemplarEnUso)
                                        <x-etiqueta-estado variant="info" dot>En uso</x-etiqueta-estado>
                                    @else
                                        <x-etiqueta-estado variant="danger" dot>No disponible</x-etiqueta-estado>
                                    @endif
                                </dd>
                            </div>
                            <div>
                                <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Condición derivada</dt>
                                <dd class="mt-1 text-ink">{{ $etiquetaCondicion }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Lectura activa</dt>
                                <dd class="mt-1 text-ink">{{ $ejemplarEnUso ? 'Sí' : 'No' }}</dd>
                            </div>
                        </dl>
                    </x-panel>

                    @if (! $lectura->estaFinalizada())
                        @if ($bloqueadoPorRestriccion)
                            <x-panel title="Finalizar lectura">
                                <p class="rounded-md border border-warning-line bg-warning-soft px-4 py-3 text-xs font-semibold text-warning">
                                    Este ejemplar es restringido: solo el Director puede registrar su devolución e inspección (RN-06).
                                </p>
                            </x-panel>
                        @elseif ($gestionaDevoluciones)
                            <x-panel title="Finalizar lectura" description="Toda devolución exige la inspección física del ejemplar (RN-04).">
                                <form method="POST" action="{{ route('lecturas.finalizar', $lectura) }}" class="space-y-4">
                                    @csrf
                                    @method('PATCH')

                                    <div>
                                        <x-input-label for="resultado" value="Resultado de la inspección *" />
                                        <select id="resultado" name="resultado" required
                                            class="mt-1 block w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee"
                                            aria-describedby="resultado-error" aria-invalid="{{ $errors->has('resultado') ? 'true' : 'false' }}">
                                            <option value="">Seleccione el resultado</option>
                                            @foreach (\App\Models\Inspeccion::resultados() as $value => $label)
                                                <option value="{{ $value }}" @selected(old('resultado') === $value)>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                        <div id="resultado-error">
                                            <x-input-error :messages="$errors->get('resultado')" class="mt-2" />
                                        </div>
                                    </div>

                                    <div>
                                        <x-input-label for="observaciones" value="Observaciones" />
                                        <textarea id="observaciones" name="observaciones" rows="3"
                                            class="mt-1 block w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm placeholder:text-muted focus:border-coffee focus:ring-2 focus:ring-coffee"
                                            placeholder="Hallazgos, daños o notas de la inspección...">{{ old('observaciones') }}</textarea>
                                        <div>
                                            <x-input-error :messages="$errors->get('observaciones')" class="mt-2" />
                                        </div>
                                    </div>

                                    <button type="submit"
                                            class="inline-flex w-full items-center justify-center gap-2 rounded-md bg-primary px-4 py-2.5 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 active:bg-primary-active">
                                        Finalizar con inspección
                                    </button>
                                </form>
                            </x-panel>
                        @endif
                    @endif

                    @if ($inspeccionValida && ! $inspeccionValida->esCorreccion())
                        @if ($bloqueadoPorRestriccion)
                            <x-panel title="Corregir inspección">
                                <p class="rounded-md border border-warning-line bg-warning-soft px-4 py-3 text-xs font-semibold text-warning">
                                    Este ejemplar es restringido: solo el Director puede corregir su inspección (RN-06).
                                </p>
                            </x-panel>
                        @elseif ($gestionaDevoluciones)
                            <x-panel title="Corregir inspección" description="Cada inspección original admite una sola corrección.">
                                <form method="POST" action="{{ route('inspecciones.corregir', $inspeccionValida) }}" class="space-y-4">
                                    @csrf
                                    @method('PATCH')

                                    <div>
                                        <x-input-label for="resultado_correccion" value="Resultado corregido *" />
                                        <select id="resultado_correccion" name="resultado" required
                                            class="mt-1 block w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee"
                                            aria-describedby="resultado_correccionado-error" aria-invalid="{{ $errors->has('resultado') ? 'true' : 'false' }}">
                                            <option value="">Seleccione el resultado</option>
                                            @foreach (\App\Models\Inspeccion::resultados() as $value => $label)
                                                <option value="{{ $value }}" @selected(old('resultado') === $value)>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                        <div id="resultado_correccionado-error">
                                            <x-input-error :messages="$errors->get('resultado')" class="mt-2" />
                                        </div>
                                    </div>

                                    <div>
                                        <x-input-label for="observaciones_correccion" value="Motivo de la corrección" />
                                        <textarea id="observaciones_correccion" name="observaciones" rows="3"
                                            class="mt-1 block w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm placeholder:text-muted focus:border-coffee focus:ring-2 focus:ring-coffee"
                                            placeholder="Explique por qué se corrige la inspección...">{{ old('observaciones') }}</textarea>
                                        <div>
                                            <x-input-error :messages="$errors->get('observaciones')" class="mt-2" />
                                        </div>
                                    </div>

                                    <button type="submit"
                                            class="inline-flex w-full items-center justify-center gap-2 rounded-md border border-line-strong bg-parchment px-4 py-2.5 text-xs font-bold uppercase tracking-widest text-coffee shadow-sm transition-colors duration-150 hover:border-coffee hover:bg-surface-muted focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2">
                                        Registrar corrección
                                    </button>
                                </form>
                            </x-panel>
                        @endif
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
