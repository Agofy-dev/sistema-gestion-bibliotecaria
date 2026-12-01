<x-app-layout>
    @php
        $ejemplar = $reading->ejemplar;
        $canManageReturns = Auth::user()->tienePermiso('gestionar_devoluciones');
        $isDirector = Auth::user()->tieneRol('director');
        $restrictedBlocked = (bool) $ejemplar?->es_restringido && ! $isDirector;
        $condition = $ejemplar?->condicion_fisica;
        $conditionLabel = $condition !== null
            ? (\App\Models\Inspeccion::RESULTADOS[$condition] ?? $condition)
            : 'Sin inspecciones';
        $copyAvailable = $ejemplar?->esta_disponible ?? false;
        $copyBusy = $ejemplar?->tieneLecturaActiva() ?? false;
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
                :description="'Lectura #'.$reading->id.' · '.($reading->lector?->nombre_completo ?? 'Lector eliminado')">
                <x-slot name="actions">
                    @if ($reading->estaActiva())
                        <x-etiqueta-estado variant="info" dot>Activa</x-etiqueta-estado>
                    @else
                        <x-etiqueta-estado variant="success" dot>Finalizada</x-etiqueta-estado>
                    @endif

                    @if ($ejemplar?->es_restringido)
                        <x-etiqueta-estado variant="warning">Restringido</x-etiqueta-estado>
                    @endif

                    <a href="{{ route('readings.index') }}"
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
                                    {{ $reading->lector?->nombre_completo ?? '—' }}
                                    <span class="block text-xs font-normal text-muted">
                                        {{ $reading->lector?->cedula ?? '—' }}
                                    </span>
                                </dd>
                            </div>
                            <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                                <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Ejemplar</dt>
                                <dd class="text-sm font-semibold text-ink sm:col-span-2">
                                    {{ $ejemplar?->libro?->titulo ?? 'Ejemplar eliminado' }}
                                    <span class="block text-xs font-normal text-muted">
                                        Código {{ $ejemplar?->codigo_barras ?? '—' }}
                                    </span>
                                </dd>
                            </div>
                            <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                                <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Registrada por</dt>
                                <dd class="text-sm text-ink sm:col-span-2">{{ $reading->registradoPor?->nombre_completo ?? '—' }}</dd>
                            </div>
                            <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                                <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Inicio</dt>
                                <dd class="text-sm text-ink sm:col-span-2">{{ $reading->iniciada_en?->format('d/m/Y H:i') ?? '—' }}</dd>
                            </div>
                            <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                                <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Finalización</dt>
                                <dd class="text-sm text-ink sm:col-span-2">{{ $reading->finalizada_en?->format('d/m/Y H:i') ?? 'Aún activa' }}</dd>
                            </div>
                            <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                                <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Condición física</dt>
                                <dd class="text-sm text-ink sm:col-span-2">
                                    <x-etiqueta-estado :variant="$condition === \App\Models\Inspeccion::RESULTADO_CON_DANOS ? 'danger' : ($condition === null ? 'neutral' : 'success')">
                                        {{ $conditionLabel }}
                                    </x-etiqueta-estado>
                                </dd>
                            </div>
                        </dl>
                    </x-panel>

                    <x-panel
                        title="Cronología de inspecciones"
                        description="La inspección válida es la que ninguna corrección posterior reemplaza.">
                        @if ($reading->inspecciones->isEmpty())
                            <x-estado-vacio
                                title="Sin inspecciones registradas"
                                description="La lectura sigue activa o su cierre no dejó inspección. Finalice la lectura para registrar la devolución física." />
                        @else
                            <ol class="relative space-y-6 border-l border-line pl-6">
                                @foreach ($reading->inspecciones as $inspection)
                                    <li class="relative">
                                        <span class="absolute -left-2 top-1.5 h-3 w-3 rounded-full border border-line-strong bg-coffee ring-4 ring-parchment" aria-hidden="true"></span>

                                        <div class="flex flex-wrap items-center gap-2">
                                            <x-etiqueta-estado :variant="$inspection->resultado === \App\Models\Inspeccion::RESULTADO_CON_DANOS ? 'danger' : 'success'">
                                                {{ $inspection->etiquetaResultado() }}
                                            </x-etiqueta-estado>

                                            @if ($inspection->esCorreccion())
                                                <x-etiqueta-estado variant="info">Corrección de #{{ $inspection->corrige_inspeccion_id }}</x-etiqueta-estado>
                                            @else
                                                <x-etiqueta-estado variant="neutral">Original</x-etiqueta-estado>
                                            @endif

                                            @if ($inspection->esValida())
                                                <x-etiqueta-estado variant="success" dot>Válida</x-etiqueta-estado>
                                            @endif
                                        </div>

                                        <p class="mt-2 text-xs font-semibold uppercase tracking-wide text-muted">
                                            {{ $inspection->inspeccionadoPor?->nombre_completo ?? 'Inspector eliminado' }}
                                            · {{ $inspection->inspeccionada_en?->format('d/m/Y H:i') }}
                                        </p>

                                        @if ($inspection->observaciones)
                                            <p class="mt-2 whitespace-pre-line text-sm text-ink">{{ $inspection->observaciones }}</p>
                                        @endif
                                    </li>
                                @endforeach
                            </ol>
                        @endif
                    </x-panel>
                </div>

                <div class="space-y-6">
                    <x-panel title="Estado del ejemplar">
                        <dl class="space-y-4 text-sm">
                            <div>
                                <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Disponibilidad</dt>
                                <dd class="mt-1">
                                    @if ($copyAvailable)
                                        <x-etiqueta-estado variant="success" dot>Disponible</x-etiqueta-estado>
                                    @elseif ($copyBusy)
                                        <x-etiqueta-estado variant="info" dot>En uso</x-etiqueta-estado>
                                    @else
                                        <x-etiqueta-estado variant="danger" dot>No disponible</x-etiqueta-estado>
                                    @endif
                                </dd>
                            </div>
                            <div>
                                <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Condición derivada</dt>
                                <dd class="mt-1 text-ink">{{ $conditionLabel }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Lectura activa</dt>
                                <dd class="mt-1 text-ink">{{ $copyBusy ? 'Sí' : 'No' }}</dd>
                            </div>
                        </dl>
                    </x-panel>

                    @if ($reading->estaActiva())
                        @if ($restrictedBlocked)
                            <x-panel title="Finalizar lectura">
                                <p class="rounded-md border border-warning-line bg-warning-soft px-4 py-3 text-xs font-semibold text-warning">
                                    Este ejemplar es restringido: solo el Director puede registrar su devolución e inspección (RN-06).
                                </p>
                            </x-panel>
                        @elseif ($canManageReturns)
                            <x-panel title="Finalizar lectura" description="Toda devolución exige la inspección física del ejemplar (RN-04).">
                                <form method="POST" action="{{ route('readings.finalize', $reading) }}" class="space-y-4">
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

                    @if ($validInspection && ! $validInspection->esCorreccion())
                        @if ($restrictedBlocked)
                            <x-panel title="Corregir inspección">
                                <p class="rounded-md border border-warning-line bg-warning-soft px-4 py-3 text-xs font-semibold text-warning">
                                    Este ejemplar es restringido: solo el Director puede corregir su inspección (RN-06).
                                </p>
                            </x-panel>
                        @elseif ($canManageReturns)
                            <x-panel title="Corregir inspección" description="Cada inspección original admite una sola corrección.">
                                <form method="POST" action="{{ route('inspections.correct', $validInspection) }}" class="space-y-4">
                                    @csrf
                                    @method('PATCH')

                                    <div>
                                        <x-input-label for="correction_result" value="Resultado corregido *" />
                                        <select id="correction_result" name="resultado" required
                                            class="mt-1 block w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee"
                                            aria-describedby="correction_resultado-error" aria-invalid="{{ $errors->has('resultado') ? 'true' : 'false' }}">
                                            <option value="">Seleccione el resultado</option>
                                            @foreach (\App\Models\Inspeccion::resultados() as $value => $label)
                                                <option value="{{ $value }}" @selected(old('resultado') === $value)>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                        <div id="correction_resultado-error">
                                            <x-input-error :messages="$errors->get('resultado')" class="mt-2" />
                                        </div>
                                    </div>

                                    <div>
                                        <x-input-label for="correction_observations" value="Motivo de la corrección" />
                                        <textarea id="correction_observations" name="observaciones" rows="3"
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
