<x-app-layout>
    @php
        $sancion = $incidencia->sancion;
        $estadoVariante = match ($incidencia->estado) {
            \App\Models\Incidencia::ESTADO_SANCIONADA => 'danger',
            \App\Models\Incidencia::ESTADO_SIN_SANCION => 'success',
            default => 'warning',
        };
    @endphp

    <div class="min-h-screen bg-paper py-8 sm:py-10">
        <div class="mx-auto max-w-5xl space-y-6 px-4 sm:px-6 lg:px-8">

            @if (session('success'))
                <x-alerta type="success" :message="session('success')" />
            @endif

            @if (session('error'))
                <x-alerta type="error" :message="session('error')" />
            @endif

            <x-encabezado-pagina
                eyebrow="Circulación"
                title="Detalle de la incidencia"
                description="{{ $incidencia->lector?->nombre_completo ?? 'Lector' }} · {{ $incidencia->ocurrida_en?->format('d/m/Y H:i') }}">
                <x-slot name="breadcrumb">
                    <a href="{{ route('incidencias.listar') }}" class="hover:text-coffee">← Volver a incidencias</a>
                </x-slot>
                <x-slot name="actions">
                    <x-etiqueta-estado :variant="$estadoVariante" dot>{{ $incidencia->etiquetaEstado() }}</x-etiqueta-estado>
                    @if ($incidencia->estaPendiente() && $sancion === null)
                        <x-enlace-accion :href="route('incidencias.editar', $incidencia)" variant="edit">
                            Editar
                        </x-enlace-accion>
                        <x-enlace-accion :href="route('incidencias.descartar', $incidencia)" variant="edit"
                            method="PATCH" confirm="¿Cerrar esta incidencia sin sanción? La decisión queda registrada.">
                            Cerrar sin sanción
                        </x-enlace-accion>
                    @endif
                </x-slot>
            </x-encabezado-pagina>

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <div class="space-y-6 lg:col-span-2">
                    <x-panel title="Hecho registrado">
                        <dl class="space-y-4 text-sm">
                            <div>
                                <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Descripción</dt>
                                <dd class="mt-1 whitespace-pre-line text-ink">{{ $incidencia->descripcion }}</dd>
                            </div>
                            @if (filled($incidencia->observaciones))
                                <div>
                                    <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Observaciones</dt>
                                    <dd class="mt-1 whitespace-pre-line text-ink">{{ $incidencia->observaciones }}</dd>
                                </div>
                            @endif
                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div>
                                    <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Fecha del hecho</dt>
                                    <dd class="mt-1 text-ink">{{ $incidencia->ocurrida_en?->format('d/m/Y H:i') ?? '—' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Registrada por</dt>
                                    <dd class="mt-1 text-ink">{{ $incidencia->registradoPor?->nombre_completo ?? '—' }}</dd>
                                </div>
                            </div>
                        </dl>
                    </x-panel>

                    <x-panel title="Vínculo con la circulación">
                        @if ($incidencia->lectura === null && $incidencia->ejemplar === null)
                            <p class="text-sm text-muted">La incidencia no está vinculada a una lectura ni a un ejemplar.</p>
                        @else
                            <dl class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
                                <div>
                                    <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Lectura</dt>
                                    <dd class="mt-1 text-ink">
                                        @if ($incidencia->lectura)
                                            #{{ $incidencia->lectura->id }} ·
                                            {{ $incidencia->lectura->iniciada_en?->format('d/m/Y H:i') }}
                                        @else
                                            —
                                        @endif
                                    </dd>
                                </div>
                                <div>
                                    <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Ejemplar</dt>
                                    <dd class="mt-1 text-ink">
                                        @if ($incidencia->ejemplar)
                                            {{ $incidencia->ejemplar->libro?->titulo ?? 'Ejemplar' }}
                                            · {{ $incidencia->ejemplar->cota }}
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
                        <p class="text-sm font-semibold text-ink">{{ $incidencia->lector?->nombre_completo ?? '—' }}</p>
                        <p class="mt-1 text-sm text-muted">{{ $incidencia->lector?->cedula ?? '—' }}</p>
                        @if ($incidencia->lector)
                            <div class="mt-4">
                                <x-enlace-accion :href="route('usuarios.listar')">Ver usuarios</x-enlace-accion>
                            </div>
                        @endif
                    </x-panel>

                    @if ($sancion !== null)
                        <x-panel title="Sanción aplicada">
                            <dl class="space-y-3 text-sm">
                                <div>
                                    <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Medida</dt>
                                    <dd class="mt-1 text-ink">{{ $sancion->etiquetaMedida() }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs font-bold uppercase tracking-wider text-coffee">Estado</dt>
                                    <dd class="mt-1"><x-etiqueta-estado :variant="$sancion->estaActiva() ? 'danger' : 'neutral'" dot>{{ $sancion->etiquetaEstado() }}</x-etiqueta-estado></dd>
                                </div>
                            </dl>
                            <div class="mt-4">
                                <x-enlace-accion :href="route('sanciones.mostrar', $sancion)">Ver sanción</x-enlace-accion>
                            </div>
                        </x-panel>
                    @elseif ($incidencia->estaPendiente())
                        <x-panel title="Registrar sanción" description="La medida aplicada es la que define la regla seleccionada.">
                            @if (\Illuminate\Support\Facades\Route::has('sanciones.aplicar') && $reglasSancion->isNotEmpty())
                                <form action="{{ route('sanciones.aplicar') }}" method="POST" class="space-y-4">
                                    @csrf
                                    <input type="hidden" name="incidencia_id" value="{{ $incidencia->id }}">

                                    <div>
                                        <x-input-label for="regla_sancion_id" value="Regla aplicable" />
                                        <select id="regla_sancion_id" name="regla_sancion_id" required
                                            class="mt-1 block w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee">
                                            <option value="">Seleccione una regla…</option>
                                            @foreach ($reglasSancion as $regla)
                                                <option value="{{ $regla->id }}" @selected(old('regla_sancion_id') == $regla->id)>
                                                    {{ $regla->conducta }} · {{ $regla->etiquetaGravedad() }} · {{ $regla->etiquetaMedida() }}
                                                </option>
                                            @endforeach
                                        </select>
                                        <x-input-error :messages="$errors->get('regla_sancion_id')" class="mt-2" />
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
