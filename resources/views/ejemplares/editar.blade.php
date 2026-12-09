<x-app-layout>
    <div class="min-h-screen bg-paper py-8 sm:py-10">
        <div class="mx-auto max-w-3xl space-y-6 px-4 sm:px-6 lg:px-8">

            <x-encabezado-pagina
                eyebrow="Acervo y catálogo"
                title="Editar ejemplar"
                :description="'Actualice los datos del ejemplar '.$ejemplar->cota.'.'">
            </x-encabezado-pagina>

            <x-panel>
                <form method="POST" action="{{ route('ejemplares.actualizar', $ejemplar) }}" class="space-y-6">
                    @csrf
                    @method('PUT')

                    <div class="space-y-4">
                        <div>
                            <x-input-label for="libro_id" value="Obra *" />
                            <select id="libro_id" name="libro_id" required
                                class="mt-1 block w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee"
                                aria-describedby="libro_id-error" aria-invalid="{{ $errors->has('libro_id') ? 'true' : 'false' }}">
                                <option value="">Seleccione una obra</option>
                                @foreach ($libros as $libro)
                                    <option value="{{ $libro->id }}" @selected(old('libro_id', $ejemplar->libro_id) == $libro->id)>
                                        {{ $libro->titulo }} {{ $libro->isbn ? '('.$libro->isbn.')' : '' }}
                                    </option>
                                @endforeach
                            </select>
                            <div id="libro_id-error">
                                <x-input-error :messages="$errors->get('libro_id')" class="mt-2" />
                            </div>
                        </div>

                        <div>
                            <x-input-label for="donacion_id" value="Donación de procedencia" />
                            <select id="donacion_id" name="donacion_id"
                                class="mt-1 block w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee"
                                aria-describedby="donacion_id-help donacion_id-error" aria-invalid="{{ $errors->has('donacion_id') ? 'true' : 'false' }}">
                                <option value="">Sin donación asociada</option>
                                @foreach ($donaciones as $donacion)
                                    <option value="{{ $donacion->id }}" @selected(old('donacion_id', $ejemplar->donacion_id) == $donacion->id)>
                                        #{{ $donacion->id }} · {{ $donacion->donante?->nombre ?? '—' }} · {{ $donacion->recibida_en?->format('d/m/Y') }}
                                    </option>
                                @endforeach
                            </select>
                            <p id="donacion_id-help" class="mt-1 text-xs text-muted">
                                Solo se listan donaciones bibliográficas aceptadas (RF-12).
                            </p>
                            <div id="donacion_id-error">
                                <x-input-error :messages="$errors->get('donacion_id')" class="mt-2" />
                            </div>
                        </div>

                        <div>
                            <x-input-label for="cota" value="Cota *" />
                            <x-text-input id="cota" name="cota" type="text" value="{{ old('cota', $ejemplar->cota) }}" class="mt-1 block w-full" required
                                aria-describedby="cota-error" aria-invalid="{{ $errors->has('cota') ? 'true' : 'false' }}" />
                            <div id="cota-error">
                                <x-input-error :messages="$errors->get('cota')" class="mt-2" />
                            </div>
                        </div>

                        <div>
                            <x-input-label for="estado_operativo" value="Estado operativo *" />
                            <select id="estado_operativo" name="estado_operativo" required
                                class="mt-1 block w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee"
                                aria-describedby="estado_operativo-error" aria-invalid="{{ $errors->has('estado_operativo') ? 'true' : 'false' }}">
                                @foreach ([\App\Models\Ejemplar::ESTADO_ACTIVO, \App\Models\Ejemplar::ESTADO_PERDIDO, \App\Models\Ejemplar::ESTADO_DE_BAJA] as $estado)
                                    <option value="{{ $estado }}" @selected(old('estado_operativo', $ejemplar->estado_operativo) === $estado)>
                                        {{ $estado }}
                                    </option>
                                @endforeach
                            </select>
                            <div id="estado_operativo-error">
                                <x-input-error :messages="$errors->get('estado_operativo')" class="mt-2" />
                            </div>
                        </div>

                        @if (Auth::user()->tieneRol('director'))
                            <label for="es_restringido" class="flex items-start gap-3 rounded-md border border-line bg-surface-muted/60 p-4">
                                <input id="es_restringido" name="es_restringido" type="checkbox" value="1"
                                    class="mt-0.5 rounded border-line-strong text-coffee focus:ring-coffee"
                                    @checked(old('es_restringido', $ejemplar->es_restringido))>
                                <span>
                                    <span class="block text-sm font-semibold text-ink">Ejemplar restringido</span>
                                    <span class="block text-xs text-muted">Patrimonial: solo el Director puede operarlo.</span>
                                </span>
                            </label>
                        @else
                            <div class="rounded-md border border-line bg-surface-muted/60 p-4 text-xs text-muted">
                                La marca de restricción patrimonial solo puede asignarla el Director.
                                @if ($ejemplar->es_restringido)
                                    Este ejemplar está restringido y no puede modificarlo.
                                @endif
                            </div>
                        @endif
                    </div>

                    <div class="flex items-center justify-end gap-4 border-t border-line pt-4">
                        <a href="{{ route('ejemplares.listar') }}"
                            class="inline-flex items-center rounded-md border border-line-strong bg-parchment px-4 py-2 text-xs font-bold uppercase tracking-wider text-coffee shadow-sm transition-colors duration-150 hover:border-coffee hover:bg-surface-muted hover:text-ink focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-parchment">
                            Cancelar
                        </a>

                        <button type="submit"
                            class="inline-flex items-center rounded-md bg-primary px-5 py-2.5 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-parchment active:bg-primary-active">
                            Actualizar ejemplar
                        </button>
                    </div>
                </form>
            </x-panel>

        </div>
    </div>
</x-app-layout>
