<x-app-layout>
    @php
        $tipoActual = old('tipo', $tipoSeleccionado);
        $formatoActual = old('formato', 'pdf');
        $descripciones = [
            \App\Services\Reportes\GeneradorReportes::TIPO_LECTURAS => 'Lecturas en sala: lector, obra, ejemplar, inicio, fin y estado.',
            \App\Services\Reportes\GeneradorReportes::TIPO_INVENTARIO => 'Estado del acervo: ejemplares, estado operativo, restricción y disponibilidad derivada.',
            \App\Services\Reportes\GeneradorReportes::TIPO_DONACIONES => 'Donaciones: donante, tipo, estado, moneda y monto (sin mezclar monedas).',
            \App\Services\Reportes\GeneradorReportes::TIPO_SANCIONES => 'Sanciones: lector, conducta, gravedad, medida y vigencia.',
        ];
    @endphp

    <div class="min-h-screen bg-paper py-10">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">

            <x-encabezado-pagina
                eyebrow="Administración"
                title="Reportes"
                description="Seleccione un tipo de reporte, ajuste los filtros disponibles y descárguelo en PDF o Excel. Los reportes se construyen en el momento a partir de los registros existentes." />

            @if ($errors->any())
                <x-alerta type="error" message="Revise los campos marcados: hay datos inválidos para generar el reporte." />
            @endif

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <x-panel class="lg:col-span-2" title="Configurar reporte" description="Los filtros son opcionales: sin filtros se exporta el reporte completo.">
                    <form method="POST" action="{{ route('reportes.exportar') }}" class="space-y-6"
                          x-data="{ tipo: @js($tipoActual) }">
                        @csrf

                        <div>
                            <x-input-label for="reporte-tipo" value="Tipo de reporte" />
                            <select id="reporte-tipo" name="tipo" x-model="tipo"
                                    class="w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee">
                                @foreach ($tipos as $valor => $etiqueta)
                                    <option value="{{ $valor }}" @selected($tipoActual === $valor)>{{ $etiqueta }}</option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('tipo')" class="mt-2" name="tipo" />
                        </div>

                        <fieldset>
                            <legend class="mb-2 block text-sm font-medium text-ink">Formato de descarga</legend>
                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <label class="flex cursor-pointer items-center gap-3 rounded-md border border-line-strong bg-input px-4 py-3 text-sm text-ink shadow-sm transition hover:border-coffee">
                                    <input type="radio" name="formato" value="pdf" @checked($formatoActual === 'pdf')
                                           class="border-line-strong text-coffee focus:ring-2 focus:ring-coffee">
                                    <span>
                                        <span class="block font-semibold">PDF</span>
                                        <span class="block text-xs text-muted">Documento listo para imprimir o archivar.</span>
                                    </span>
                                </label>
                                <label class="flex cursor-pointer items-center gap-3 rounded-md border border-line-strong bg-input px-4 py-3 text-sm text-ink shadow-sm transition hover:border-coffee">
                                    <input type="radio" name="formato" value="excel" @checked($formatoActual === 'excel')
                                           class="border-line-strong text-coffee focus:ring-2 focus:ring-coffee">
                                    <span>
                                        <span class="block font-semibold">Excel (.xlsx)</span>
                                        <span class="block text-xs text-muted">Hoja de cálculo con filtros y columnas.</span>
                                    </span>
                                </label>
                            </div>
                            <x-input-error :messages="$errors->get('formato')" class="mt-2" name="formato" />
                        </fieldset>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <x-input-label for="reporte-desde" value="Desde" />
                                <x-text-input id="reporte-desde" name="desde" type="date" class="mt-1 block w-full"
                                              :value="old('desde', $filtros['desde'])" />
                                <x-input-error :messages="$errors->get('desde')" class="mt-2" name="desde" />
                            </div>
                            <div>
                                <x-input-label for="reporte-hasta" value="Hasta" />
                                <x-text-input id="reporte-hasta" name="hasta" type="date" class="mt-1 block w-full"
                                              :value="old('hasta', $filtros['hasta'])" />
                                <x-input-error :messages="$errors->get('hasta')" class="mt-2" name="hasta" />
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <x-input-label value="Estado" />
                                @foreach ($tipos as $clave => $etiqueta)
                                    <select id="reporte-estado-{{ $clave }}" name="estado"
                                            x-show="tipo === @js($clave)" :disabled="tipo !== @js($clave)" x-cloak
                                            class="w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee">
                                        <option value="">Todos los estados</option>
                                        @foreach ($estados[$clave] as $valor => $etiquetaEstado)
                                            <option value="{{ $valor }}" @selected(old('estado') === $valor)>{{ $etiquetaEstado }}</option>
                                        @endforeach
                                    </select>
                                @endforeach
                                <p class="mt-1 text-xs text-muted">Las opciones cambian según el tipo de reporte.</p>
                                <x-input-error :messages="$errors->get('estado')" class="mt-2" name="estado" />
                            </div>
                            <div>
                                <x-input-label for="reporte-entidad" value="Entidad relacionada (ID)" />
                                <x-text-input id="reporte-entidad" name="entidad" type="number" min="1" class="mt-1 block w-full"
                                              :value="old('entidad', $filtros['entidad'])" placeholder="Opcional" />
                                <p class="mt-1 text-xs text-muted">Lector, obra o donante según el reporte.</p>
                                <x-input-error :messages="$errors->get('entidad')" class="mt-2" name="entidad" />
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-3 border-t border-line pt-5">
                            <x-primary-button>
                                <svg class="mr-2 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                                </svg>
                                Generar y descargar
                            </x-primary-button>
                            <span class="text-xs text-muted">El archivo se genera en el servidor y se elimina después de la descarga.</span>
                        </div>
                    </form>
                </x-panel>

                <x-panel title="Reportes disponibles" description="Cuatro grupos confirmados por el RF-18.">
                    <ul class="space-y-4">
                        @foreach ($tipos as $valor => $etiqueta)
                            <li class="rounded-md border border-line bg-surface-muted/50 p-4">
                                <div class="flex items-start justify-between gap-3">
                                    <div>
                                        <h3 class="text-sm font-bold text-ink">{{ $etiqueta }}</h3>
                                        <p class="mt-1 text-xs text-muted">{{ $descripciones[$valor] ?? '' }}</p>
                                    </div>
                                    <x-etiqueta-estado variant="info">PDF · Excel</x-etiqueta-estado>
                                </div>
                            </li>
                        @endforeach
                    </ul>

                    <div class="mt-5 rounded-md border border-line-strong bg-parchment p-4 text-xs text-muted">
                        <p class="font-semibold text-ink">Trazabilidad</p>
                        <p class="mt-1">Cada exportación se registra en la auditoría institucional con su causante, tipo, formato y filtros aplicados.</p>
                    </div>
                </x-panel>
            </div>
        </div>
    </div>
</x-app-layout>
