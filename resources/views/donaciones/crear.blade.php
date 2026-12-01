<x-app-layout>
    <div class="min-h-screen bg-paper py-8 sm:py-10">
        <div class="mx-auto max-w-4xl space-y-6 px-4 sm:px-6 lg:px-8">

            <x-encabezado-pagina
                eyebrow="Circulación"
                title="Registrar donación"
                description="Documente la donación recibida. El Director decidirá su aceptación o rechazo.">
            </x-encabezado-pagina>

            @if ($donantes->isEmpty())
                <x-panel>
                    <x-estado-vacio
                        title="No hay donantes registrados"
                        description="Antes de registrar una donación debe existir el donante que la realiza.">
                        <x-slot name="action">
                            <a href="{{ route('donantes.crear') }}"
                               class="inline-flex items-center justify-center gap-2 rounded-md bg-primary px-4 py-2 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 active:bg-primary-active">
                                Registrar donante
                            </a>
                        </x-slot>
                    </x-estado-vacio>
                </x-panel>
            @else
                <x-panel>
                    <form method="POST" action="{{ route('donaciones.guardar') }}" class="space-y-6"
                          x-data="{ tipoDonacion: {{ \Illuminate\Support\Js::from(old('tipo_donacion', \App\Models\Donacion::TIPO_BIBLIOGRAFICA)) }} }">
                        @csrf

                        <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                            <div>
                                <x-input-label for="donante_id" value="Donante *" />
                                <select id="donante_id" name="donante_id" required
                                    class="mt-1 block w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee"
                                    aria-describedby="donante_id-error" aria-invalid="{{ $errors->has('donante_id') ? 'true' : 'false' }}">
                                    <option value="">Seleccione un donante</option>
                                    @foreach ($donantes as $donante)
                                        <option value="{{ $donante->id }}" @selected(old('donante_id') == $donante->id)>
                                            {{ $donante->nombre }} — {{ \App\Models\Donante::tipos()[$donante->tipo_donante] ?? $donante->tipo_donante }}
                                        </option>
                                    @endforeach
                                </select>
                                <div id="donante_id-error">
                                    <x-input-error :messages="$errors->get('donante_id')" class="mt-2" />
                                </div>
                            </div>

                            <div>
                                <x-input-label for="tipo_donacion" value="Tipo de donación *" />
                                <select id="tipo_donacion" name="tipo_donacion" required x-model="tipoDonacion"
                                    class="mt-1 block w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee"
                                    aria-describedby="tipo_donacion-error" aria-invalid="{{ $errors->has('tipo_donacion') ? 'true' : 'false' }}">
                                    @foreach ($tiposDonacion as $key => $label)
                                        <option value="{{ $key }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                                <div id="tipo_donacion-error">
                                    <x-input-error :messages="$errors->get('tipo_donacion')" class="mt-2" />
                                </div>
                            </div>

                            <div>
                                <x-input-label for="recibida_en" value="Fecha de recepción *" />
                                <x-text-input id="recibida_en" name="recibida_en" type="date"
                                    value="{{ old('recibida_en', now()->format('Y-m-d')) }}" class="mt-1 block w-full" required
                                    aria-describedby="recibida_en-error" aria-invalid="{{ $errors->has('recibida_en') ? 'true' : 'false' }}" />
                                <div id="recibida_en-error">
                                    <x-input-error :messages="$errors->get('recibida_en')" class="mt-2" />
                                </div>
                            </div>

                            <div>
                                <x-input-label for="descripcion" value="Descripción de lo recibido *" />
                                <textarea id="descripcion" name="descripcion" rows="3" required
                                    class="mt-1 block w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm placeholder:text-muted focus:border-coffee focus:ring-2 focus:ring-coffee"
                                    placeholder="Detalle general de los libros, artículos o aporte recibido..."
                                    aria-describedby="descripcion-error" aria-invalid="{{ $errors->has('descripcion') ? 'true' : 'false' }}">{{ old('descripcion') }}</textarea>
                                <div id="descripcion-error">
                                    <x-input-error :messages="$errors->get('descripcion')" class="mt-2" />
                                </div>
                            </div>
                        </div>

                        <div x-show="tipoDonacion === '{{ \App\Models\Donacion::TIPO_MONETARIA }}'" x-cloak
                             class="grid grid-cols-1 gap-6 rounded-md border border-line bg-surface-muted/60 p-4 md:grid-cols-2">
                            <div>
                                <x-input-label for="monto" value="Importe *" />
                                <x-text-input id="monto" name="monto" type="number" step="0.01" min="0.01"
                                    value="{{ old('monto') }}" class="mt-1 block w-full"
                                    x-bind:required="tipoDonacion === '{{ \App\Models\Donacion::TIPO_MONETARIA }}'"
                                    aria-describedby="monto-error" aria-invalid="{{ $errors->has('monto') ? 'true' : 'false' }}" />
                                <div id="monto-error">
                                    <x-input-error :messages="$errors->get('monto')" class="mt-2" />
                                </div>
                            </div>
                            <div>
                                <x-input-label for="moneda" value="Moneda *" />
                                <select id="moneda" name="moneda"
                                    class="mt-1 block w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee"
                                    x-bind:required="tipoDonacion === '{{ \App\Models\Donacion::TIPO_MONETARIA }}'"
                                    aria-describedby="moneda-error" aria-invalid="{{ $errors->has('moneda') ? 'true' : 'false' }}">
                                    <option value="">Seleccione una moneda</option>
                                    @foreach ($monedas as $key => $label)
                                        <option value="{{ $key }}" @selected(old('moneda') === $key)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                <div id="moneda-error">
                                    <x-input-error :messages="$errors->get('moneda')" class="mt-2" />
                                </div>
                            </div>
                        </div>

                        <div>
                            <x-input-label for="observaciones" value="Observaciones" />
                            <textarea id="observaciones" name="observaciones" rows="2"
                                class="mt-1 block w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm placeholder:text-muted focus:border-coffee focus:ring-2 focus:ring-coffee"
                                placeholder="Notas adicionales sobre la entrega..."
                                aria-describedby="observaciones-error" aria-invalid="{{ $errors->has('observaciones') ? 'true' : 'false' }}">{{ old('observaciones') }}</textarea>
                            <div id="observaciones-error">
                                <x-input-error :messages="$errors->get('observaciones')" class="mt-2" />
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center justify-end gap-4 border-t border-line pt-4">
                            <a href="{{ route('donaciones.listar') }}"
                                class="inline-flex items-center rounded-md border border-line-strong bg-parchment px-4 py-2 text-xs font-bold uppercase tracking-wider text-coffee shadow-sm transition-colors duration-150 hover:border-coffee hover:bg-surface-muted hover:text-ink focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-parchment">
                                Cancelar
                            </a>

                            <button type="submit"
                                class="inline-flex items-center rounded-md bg-primary px-5 py-2.5 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-parchment active:bg-primary-active">
                                Registrar donación
                            </button>
                        </div>
                    </form>
                </x-panel>
            @endif

        </div>
    </div>
</x-app-layout>
