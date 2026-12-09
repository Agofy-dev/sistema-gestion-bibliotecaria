<x-app-layout>
    @php
        $variantesEstado = [
            \App\Models\Donacion::ESTADO_RECIBIDA => 'warning',
            \App\Models\Donacion::ESTADO_ACEPTADA => 'success',
            \App\Models\Donacion::ESTADO_RECHAZADA => 'danger',
        ];
    @endphp

    <div class="min-h-screen bg-paper py-8 sm:py-10">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">

            @if (session('success'))
                <x-alerta type="success" :message="session('success')" />
            @endif

            @if (session('error'))
                <x-alerta type="error" :message="session('error')" />
            @endif

            <x-encabezado-pagina
                eyebrow="Circulación"
                title="Detalle de la donación"
                :description="'Donación #'.$donacion->id.' · '.$donacion->etiquetaTipo()">
                <x-slot name="actions">
                    <x-etiqueta-estado :variant="$variantesEstado[$donacion->estado] ?? 'neutral'" dot>
                        {{ $donacion->etiquetaEstado() }}
                    </x-etiqueta-estado>
                    <a href="{{ route('donaciones.listar') }}"
                       class="inline-flex items-center rounded-md border border-line-strong bg-parchment px-4 py-2 text-xs font-bold uppercase tracking-wider text-coffee shadow-sm transition-colors duration-150 hover:border-coffee hover:bg-surface-muted hover:text-ink focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2">
                        Volver al listado
                    </a>
                </x-slot>
            </x-encabezado-pagina>

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <div class="space-y-6 lg:col-span-2">
                    <x-panel title="Datos de la donación" :padded="false">
                        <dl class="divide-y divide-line">
                            <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                                <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Donante</dt>
                                <dd class="text-sm font-semibold text-ink sm:col-span-2">
                                    {{ $donacion->donante?->nombre ?? '—' }}
                                    @if ($donacion->donante)
                                        <span class="block text-xs font-normal text-muted">
                                            {{ \App\Models\Donante::tipos()[$donacion->donante->tipo_donante] ?? $donacion->donante->tipo_donante }}
                                        </span>
                                    @endif
                                </dd>
                            </div>
                            <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                                <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Tipo</dt>
                                <dd class="text-sm text-ink sm:col-span-2">{{ $donacion->etiquetaTipo() }}</dd>
                            </div>
                            <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                                <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Fecha de recepción</dt>
                                <dd class="text-sm text-ink sm:col-span-2">{{ $donacion->recibida_en?->format('d/m/Y') ?? '—' }}</dd>
                            </div>
                            <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                                <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Descripción</dt>
                                <dd class="whitespace-pre-line text-sm text-ink sm:col-span-2">{{ $donacion->descripcion }}</dd>
                            </div>
                            <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                                <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Observaciones</dt>
                                <dd class="whitespace-pre-line text-sm text-muted sm:col-span-2">{{ $donacion->observaciones ?: '—' }}</dd>
                            </div>
                            @if ($donacion->esMonetaria())
                                <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                                    <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Importe</dt>
                                    <dd class="text-sm font-semibold text-ink sm:col-span-2">
                                        {{ number_format((float) $donacion->monto, 2, ',', '.') }}
                                        {{ $donacion->etiquetaMoneda() }}
                                    </dd>
                                </div>
                            @endif
                            <div class="grid grid-cols-1 gap-2 px-6 py-4 sm:grid-cols-3">
                                <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Registrada por</dt>
                                <dd class="text-sm text-muted sm:col-span-2">
                                    {{ $donacion->registradoPor?->nombre_completo ?? '—' }}
                                    <span class="block text-xs">{{ $donacion->created_at?->format('d/m/Y H:i') ?? '—' }}</span>
                                </dd>
                            </div>
                        </dl>
                    </x-panel>

                    <x-panel title="Renglones de la donación" :padded="false">
                        @if ($donacion->renglones->isEmpty())
                            <x-estado-vacio
                                title="Sin renglones detallados"
                                description="Esta donación se registró con el encabezado anterior. Los renglones se capturan desde el nuevo formulario de registro." />
                        @else
                            <div class="overflow-x-auto">
                                <table class="w-full text-left text-sm text-ink">
                                    <caption class="sr-only">Renglones de la donación</caption>
                                    <thead class="border-b border-line-strong bg-surface-muted text-xs font-bold uppercase tracking-wider text-primary">
                                        <tr>
                                            <th scope="col" class="px-4 py-3">Tipo</th>
                                            <th scope="col" class="px-4 py-3">Descripción</th>
                                            <th scope="col" class="px-4 py-3">Autor</th>
                                            <th scope="col" class="px-4 py-3">Cantidad</th>
                                            <th scope="col" class="px-4 py-3">Importe</th>
                                            <th scope="col" class="px-4 py-3">Moneda</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-line">
                                        @foreach ($donacion->renglones as $renglon)
                                            <tr class="transition-colors duration-150 hover:bg-surface-muted/60">
                                                <td class="whitespace-nowrap px-4 py-3">
                                                    <x-etiqueta-estado :variant="$renglon->esMonetaria() ? 'info' : 'neutral'">
                                                        {{ $renglon->etiquetaTipo() }}
                                                    </x-etiqueta-estado>
                                                </td>
                                                <td class="px-4 py-3 text-ink">{{ $renglon->descripcion }}</td>
                                                <td class="px-4 py-3 text-muted">{{ $renglon->autor ?: '—' }}</td>
                                                <td class="whitespace-nowrap px-4 py-3 text-muted">{{ $renglon->cantidad ?? '—' }}</td>
                                                <td class="whitespace-nowrap px-4 py-3 text-muted">
                                                    {{ $renglon->monto !== null ? number_format((float) $renglon->monto, 2, ',', '.') : '—' }}
                                                </td>
                                                <td class="whitespace-nowrap px-4 py-3 text-muted">{{ $renglon->etiquetaMoneda() ?? '—' }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </x-panel>

                    <x-panel title="Ejemplares vinculados" :padded="false">
                        @if ($ejemplares->isEmpty())
                            <x-estado-vacio
                                title="Sin ejemplares vinculados"
                                description="Los ejemplares de una donación bibliográfica aceptada se incorporan al acervo desde el catálogo y quedan enlazados a esta donación." />
                        @else
                            <div class="overflow-x-auto">
                                <table class="w-full text-left text-sm text-ink">
                                    <caption class="sr-only">Ejemplares vinculados a la donación</caption>
                                    <thead class="border-b border-line-strong bg-surface-muted text-xs font-bold uppercase tracking-wider text-primary">
                                        <tr>
                                            <th scope="col" class="px-4 py-3">Ejemplar</th>
                                            <th scope="col" class="px-4 py-3">Obra</th>
                                            <th scope="col" class="px-4 py-3">Estado operativo</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-line">
                                        @foreach ($ejemplares as $ejemplar)
                                            <tr class="transition-colors duration-150 hover:bg-surface-muted/60">
                                                <td class="px-4 py-3 font-semibold text-coffee">#{{ $ejemplar->id }}</td>
                                                <td class="px-4 py-3">{{ $ejemplar->libro?->titulo ?? '—' }}</td>
                                                <td class="px-4 py-3">
                                                    <x-etiqueta-estado variant="neutral">{{ $ejemplar->estado_operativo }}</x-etiqueta-estado>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </x-panel>
                </div>

                <div class="space-y-6">
                    <x-panel title="Decisión institucional">
                        @if ($donacion->estaRecibida())
                            @if (Auth::user()->tienePermiso('decidir_donaciones'))
                                <p class="mb-4 text-sm text-muted">
                                    La decisión es única y no reversible. Puede aceptar o rechazar la donación completa.
                                </p>

                                <form method="POST" action="{{ route('donaciones.decidir', $donacion) }}" class="space-y-4"
                                      x-data="{ decision: {{ \Illuminate\Support\Js::from(old('decision', \App\Models\Donacion::ESTADO_ACEPTADA)) }} }">
                                    @csrf
                                    @method('PATCH')

                                    <div>
                                        <x-input-label for="decision" value="Decisión *" />
                                        <select id="decision" name="decision" required x-model="decision"
                                            class="mt-1 block w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee"
                                            aria-describedby="decision-error" aria-invalid="{{ $errors->has('decision') ? 'true' : 'false' }}">
                                            <option value="{{ \App\Models\Donacion::ESTADO_ACEPTADA }}">Aceptar</option>
                                            <option value="{{ \App\Models\Donacion::ESTADO_RECHAZADA }}">Rechazar</option>
                                        </select>
                                        <div id="decision-error">
                                            <x-input-error :messages="$errors->get('decision')" class="mt-2" />
                                        </div>
                                    </div>

                                    <div>
                                        <x-input-label for="decision_observations" value="Justificación / observaciones" />
                                        <textarea id="decision_observations" name="observaciones_decision" rows="3"
                                            x-bind:required="decision === '{{ \App\Models\Donacion::ESTADO_RECHAZADA }}'"
                                            class="mt-1 block w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm placeholder:text-muted focus:border-coffee focus:ring-2 focus:ring-coffee"
                                            placeholder="Obligatoria al rechazar la donación..."
                                            aria-describedby="observaciones_decision-error" aria-invalid="{{ $errors->has('observaciones_decision') ? 'true' : 'false' }}">{{ old('observaciones_decision') }}</textarea>
                                        <p x-show="decision === '{{ \App\Models\Donacion::ESTADO_RECHAZADA }}'" x-cloak class="mt-1 text-xs font-semibold text-danger">
                                            El rechazo exige una justificación.
                                        </p>
                                        <div id="observaciones_decision-error">
                                            <x-input-error :messages="$errors->get('observaciones_decision')" class="mt-2" />
                                        </div>
                                    </div>

                                    <button type="submit"
                                        class="inline-flex w-full items-center justify-center rounded-md bg-primary px-4 py-2.5 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 active:bg-primary-active">
                                        Registrar decisión
                                    </button>
                                </form>
                            @else
                                <x-alerta type="info" message="La donación está pendiente de la decisión del Director." />
                            @endif
                        @else
                            <dl class="space-y-4">
                                <div>
                                    <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Resultado</dt>
                                    <dd class="mt-1">
                                        <x-etiqueta-estado :variant="$variantesEstado[$donacion->estado] ?? 'neutral'" dot>
                                            {{ $donacion->etiquetaEstado() }}
                                        </x-etiqueta-estado>
                                    </dd>
                                </div>
                                <div>
                                    <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Decidida por</dt>
                                    <dd class="mt-1 text-sm text-ink">{{ $donacion->decididoPor?->nombre_completo ?? '—' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Fecha de decisión</dt>
                                    <dd class="mt-1 text-sm text-ink">{{ $donacion->decidida_en?->format('d/m/Y H:i') ?? '—' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Justificación</dt>
                                    <dd class="mt-1 whitespace-pre-line text-sm text-muted">{{ $donacion->observaciones_decision ?: '—' }}</dd>
                                </div>
                            </dl>
                        @endif
                    </x-panel>

                    <x-panel title="Trazabilidad">
                        <dl class="space-y-3 text-sm">
                            <div>
                                <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Registrada</dt>
                                <dd class="mt-0.5 text-muted">{{ $donacion->created_at?->format('d/m/Y H:i') ?? '—' }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Última actualización</dt>
                                <dd class="mt-0.5 text-muted">{{ $donacion->updated_at?->format('d/m/Y H:i') ?? '—' }}</dd>
                            </div>
                        </dl>
                    </x-panel>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
