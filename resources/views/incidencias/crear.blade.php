<x-app-layout>
    <div class="min-h-screen bg-paper py-8 sm:py-10">
        <div class="mx-auto max-w-4xl space-y-6 px-4 sm:px-6 lg:px-8">

            <x-encabezado-pagina
                eyebrow="Circulación"
                title="Registrar incidencia"
                description="Documente el hecho y el lector involucrado. La sanción, si corresponde, se decide después.">
                <x-slot name="breadcrumb">
                    <a href="{{ route('incidencias.listar') }}" class="hover:text-coffee">← Volver a incidencias</a>
                </x-slot>
            </x-encabezado-pagina>

            @if ($errors->any())
                <x-alerta type="error" message="Revise los datos del formulario antes de continuar." />
            @endif

            <form action="{{ route('incidencias.guardar') }}" method="POST" class="space-y-6">
                @csrf

                <x-panel title="Datos del hecho" description="El lector y la fecha son obligatorios.">
                    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <x-input-label for="lector_id" value="Lector involucrado" />
                            <select id="lector_id" name="lector_id" required
                                class="mt-1 block w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee">
                                <option value="">Seleccione un lector…</option>
                                @foreach ($lectores as $lector)
                                    <option value="{{ $lector->id }}" @selected(old('lector_id') == $lector->id)>
                                        {{ $lector->nombre_completo }} — {{ $lector->cedula }}
                                    </option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('lector_id')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="ocurrida_en" value="Fecha y hora del hecho" />
                            <input id="ocurrida_en" type="datetime-local" name="ocurrida_en"
                                   value="{{ old('ocurrida_en', now()->format('Y-m-d\TH:i')) }}" required
                                   class="mt-1 block w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee" />
                            <x-input-error :messages="$errors->get('ocurrida_en')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="descripcion" value="Descripción del hecho" />
                            <textarea id="descripcion" name="descripcion" rows="4" required
                                class="mt-1 block w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee">{{ old('descripcion') }}</textarea>
                            <x-input-error :messages="$errors->get('descripcion')" class="mt-2" />
                        </div>

                        <div class="sm:col-span-2">
                            <x-input-label for="observaciones" value="Observaciones (opcional)" />
                            <textarea id="observaciones" name="observaciones" rows="3"
                                class="mt-1 block w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee">{{ old('observaciones') }}</textarea>
                            <x-input-error :messages="$errors->get('observaciones')" class="mt-2" />
                        </div>
                    </div>
                </x-panel>

                <x-panel title="Vínculo con la circulación (opcional)"
                         description="Si relaciona una lectura y un ejemplar, deben corresponder entre sí y pertenecer al lector indicado.">
                    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                        <div>
                            <x-input-label for="lectura_id" value="Lectura relacionada" />
                            <select id="lectura_id" name="lectura_id"
                                class="mt-1 block w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee">
                                <option value="">Sin lectura relacionada</option>
                                @foreach ($lecturas as $lectura)
                                    <option value="{{ $lectura->id }}" @selected(old('lectura_id') == $lectura->id)>
                                        #{{ $lectura->id }} · {{ $lectura->lector?->nombre_completo ?? 'Lector' }} ·
                                        {{ $lectura->ejemplar?->libro?->titulo ?? 'Ejemplar' }}
                                        ({{ $lectura->iniciada_en?->format('d/m/Y') }})
                                    </option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('lectura_id')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="ejemplar_id" value="Ejemplar afectado" />
                            <select id="ejemplar_id" name="ejemplar_id"
                                class="mt-1 block w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee">
                                <option value="">Sin ejemplar específico</option>
                                @foreach ($ejemplares as $ejemplar)
                                    <option value="{{ $ejemplar->id }}" @selected(old('ejemplar_id') == $ejemplar->id)>
                                        {{ $ejemplar->libro?->titulo ?? 'Ejemplar' }} — {{ $ejemplar->codigo_barras }}
                                    </option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('ejemplar_id')" class="mt-2" />
                        </div>
                    </div>
                </x-panel>

                <div class="flex flex-wrap items-center justify-end gap-3">
                    <a href="{{ route('incidencias.listar') }}"
                       class="inline-flex items-center justify-center rounded-md border border-line-strong bg-parchment px-4 py-2.5 text-xs font-bold uppercase tracking-widest text-coffee shadow-sm transition-colors duration-150 hover:border-coffee hover:bg-surface-muted">
                        Cancelar
                    </a>
                    <button type="submit"
                            class="inline-flex items-center justify-center rounded-md bg-primary px-4 py-2.5 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 active:bg-primary-active">
                        Registrar incidencia
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
