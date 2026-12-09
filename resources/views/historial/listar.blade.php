<x-app-layout>
    @php
        $categoriaActual = old('categoria', $categoria);
        $eventos = $eventos ?? collect();

        $hayFiltrosHistorial = ! empty($filtros['usuario'])
            || ! empty($filtros['evento'])
            || ! empty($filtros['desde'])
            || ! empty($filtros['hasta'])
            || ! empty($filtros['entidad']);

        $chipsHistorial = array_values(array_filter([
            ! empty($filtros['usuario']) ? 'Usuario: '.($usuarios->firstWhere('id', $filtros['usuario'])?->nombre_completo ?? $filtros['usuario']) : null,
            ! empty($filtros['evento']) ? 'Evento: '.$filtros['evento'] : null,
            ! empty($filtros['desde']) ? 'Desde: '.$filtros['desde'] : null,
            ! empty($filtros['hasta']) ? 'Hasta: '.$filtros['hasta'] : null,
            ! empty($filtros['entidad']) ? 'Entidad: '.$filtros['entidad'] : null,
        ]));
    @endphp

    <div class="min-h-screen bg-paper py-10">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">

            <x-encabezado-pagina
                eyebrow="Administración"
                title="Historial"
                description="Consulta de solo lectura de la actividad administrativa y de las operaciones de dominio: lecturas finalizadas, inspecciones, incidencias, sanciones y donaciones decididas.">
                <x-slot name="actions">
                    <x-etiqueta-estado variant="neutral">Solo lectura</x-etiqueta-estado>
                </x-slot>
            </x-encabezado-pagina>

            @if ($errors->any())
                <x-alerta type="error" message="Revise los filtros: hay datos inválidos para consultar el historial." />
            @endif

            <x-panel-filtros
                titulo="Filtros del historial"
                descripcion="Los filtros son opcionales y se combinan entre sí."
                boton="Filtrar"
                :accion="route('historial.listar')"
                :hay-filtros="$hayFiltrosHistorial"
                :limpiar="route('historial.listar')"
                :chips="$chipsHistorial"
                x-data="{ categoria: @js($categoriaActual) }">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <div>
                        <x-input-label for="historial-categoria" value="Categoría" />
                        <select id="historial-categoria" name="categoria" x-model="categoria"
                                class="w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee">
                            @foreach ($categorias as $value => $label)
                                <option value="{{ $value }}" @selected($categoriaActual === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('categoria')" class="mt-2" name="categoria" />
                    </div>

                    <div>
                        <x-input-label for="historial-usuario" value="Usuario" />
                        <select id="historial-usuario" name="usuario"
                                class="w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee">
                            <option value="">Todos los usuarios</option>
                            @foreach ($usuarios as $usuario)
                                <option value="{{ $usuario->id }}" @selected((string) old('usuario') === (string) $usuario->id)>
                                    {{ $usuario->nombre_completo }}
                                </option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('usuario')" class="mt-2" name="usuario" />
                    </div>

                    <div>
                        <x-input-label for="historial-evento" value="Tipo de evento" />
                        <select id="historial-evento" name="evento"
                                x-show="categoria === 'actividad'" :disabled="categoria !== 'actividad'" x-cloak
                                class="w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee">
                            <option value="">Todos los eventos</option>
                            @foreach ($eventos as $evento)
                                <option value="{{ $evento }}" @selected(old('evento') === $evento)>
                                    {{ $evento }}
                                </option>
                            @endforeach
                        </select>
                        <p x-show="categoria === 'actividad'" class="mt-1 text-xs text-muted">Aplica solo a la actividad administrativa.</p>
                        <x-input-error :messages="$errors->get('evento')" class="mt-2" name="evento" />
                    </div>

                    <div>
                        <x-input-label for="historial-desde" value="Desde" />
                        <x-text-input id="historial-desde" name="desde" type="date" class="mt-1 block w-full"
                                      :value="old('desde', $filtros['desde'] ?? null)" />
                        <x-input-error :messages="$errors->get('desde')" class="mt-2" name="desde" />
                    </div>

                    <div>
                        <x-input-label for="historial-hasta" value="Hasta" />
                        <x-text-input id="historial-hasta" name="hasta" type="date" class="mt-1 block w-full"
                                      :value="old('hasta', $filtros['hasta'] ?? null)" />
                        <x-input-error :messages="$errors->get('hasta')" class="mt-2" name="hasta" />
                    </div>

                    <div>
                        <x-input-label for="historial-entidad" value="Entidad" />
                        <x-text-input id="historial-entidad" name="entidad" type="text" class="mt-1 block w-full"
                                      :value="old('entidad', $filtros['entidad'] ?? null)"
                                      placeholder="Clase o identificador" />
                        <p class="mt-1 text-xs text-muted">Actividad: tipo de registro (p. ej. Usuario). Dominio: ID del registro.</p>
                        <x-input-error :messages="$errors->get('entidad')" class="mt-2" name="entidad" />
                    </div>
                </div>

                <x-slot name="extras">
                    <span>{{ $entradas->total() }} registro(s) en esta categoría.</span>
                </x-slot>
            </x-panel-filtros>

            <div class="grid grid-cols-1 gap-6 xl:grid-cols-4">
                <div class="space-y-6 xl:col-span-3">
                    <x-panel :padded="false">
                        @if ($entradas->isEmpty())
                            <x-estado-vacio
                                title="Sin registros históricos"
                                description="No hay antecedentes para la categoría y los filtros seleccionados. El sistema no inventa datos que nunca se registraron." />
                        @else
                            <ul class="divide-y divide-line">
                                @foreach ($entradas as $entrada)
                                    <li class="px-6 py-5">
                                        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                                            <div class="min-w-0 space-y-1.5">
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <x-etiqueta-estado :variant="$entrada->varianteEtiqueta">{{ $entrada->etiqueta }}</x-etiqueta-estado>
                                                    <span class="text-xs font-semibold text-muted">{{ $entrada->fecha }}</span>
                                                    <span class="text-xs text-muted">· {{ $entrada->categoria }}</span>
                                                </div>
                                                <h3 class="text-sm font-bold text-ink">{{ $entrada->titulo }}</h3>
                                                <p class="text-sm text-muted">{{ $entrada->detalle }}</p>
                                                <p class="text-xs text-muted">Responsable: {{ $entrada->actor }}</p>
                                            </div>

                                            @if ($entrada->url)
                                                <div class="shrink-0">
                                                    <x-enlace-accion :href="$entrada->url">Ver registro</x-enlace-accion>
                                                </div>
                                            @endif
                                        </div>

                                        @if ($entrada->cambios !== [])
                                            <details class="mt-3 rounded-md border border-line bg-surface-muted/50 px-4 py-3">
                                                <summary class="cursor-pointer text-xs font-bold uppercase tracking-wider text-coffee">
                                                    Ver cambios registrados
                                                </summary>
                                                <div class="mt-3 overflow-x-auto">
                                                    <table class="min-w-full text-left text-xs text-ink">
                                                        <thead class="border-b border-line-strong text-xs font-bold uppercase text-primary">
                                                            <tr>
                                                                <th scope="col" class="px-3 py-2">Campo</th>
                                                                <th scope="col" class="px-3 py-2">Anterior</th>
                                                                <th scope="col" class="px-3 py-2">Nuevo</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody class="divide-y divide-line">
                                                            @foreach ($entrada->cambios as $cambio)
                                                                <tr>
                                                                    <td class="px-3 py-2 font-semibold">{{ $cambio['etiqueta'] }}</td>
                                                                    <td class="px-3 py-2 text-muted">{{ $cambio['antiguo'] }}</td>
                                                                    <td class="px-3 py-2">{{ $cambio['nuevo'] }}</td>
                                                                </tr>
                                                            @endforeach
                                                        </tbody>
                                                    </table>
                                                </div>
                                            </details>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </x-panel>

                    @if ($entradas->hasPages())
                        <x-panel :padded="false" class="px-6 py-4">
                            {{ $entradas->links() }}
                        </x-panel>
                    @endif
                </div>

                <x-panel title="Exportar historial" description="Se exporta la categoría y los filtros actuales.">
                    <form method="POST" action="{{ route('historial.exportar') }}" class="space-y-4">
                        @csrf
                        <input type="hidden" name="categoria" value="{{ $categoriaActual }}">
                        <input type="hidden" name="desde" value="{{ $filtros['desde'] ?? '' }}">
                        <input type="hidden" name="hasta" value="{{ $filtros['hasta'] ?? '' }}">
                        <input type="hidden" name="usuario" value="{{ $filtros['usuario'] ?? '' }}">
                        <input type="hidden" name="evento" value="{{ $filtros['evento'] ?? '' }}">
                        <input type="hidden" name="entidad" value="{{ $filtros['entidad'] ?? '' }}">

                        <x-input-error :messages="$errors->get('formato')" name="formato" />

                        <div class="space-y-2">
                            <x-primary-button type="submit" name="formato" value="pdf" class="w-full justify-center">
                                Descargar PDF
                            </x-primary-button>
                            <x-secondary-button type="submit" name="formato" value="excel" class="w-full justify-center">
                                Descargar Excel
                            </x-secondary-button>
                        </div>

                        <p class="text-xs text-muted">
                            El historial es inmutable: la exportación no modifica ni elimina registros. Cada descarga queda auditada.
                        </p>
                    </form>
                </x-panel>
            </div>
        </div>
    </div>
</x-app-layout>
