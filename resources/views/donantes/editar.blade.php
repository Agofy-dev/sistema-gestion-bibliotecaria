<x-app-layout>
    <div class="min-h-screen bg-paper py-8 sm:py-10">
        <div class="mx-auto max-w-4xl space-y-6 px-4 sm:px-6 lg:px-8">

            <x-encabezado-pagina
                eyebrow="Administración"
                title="Editar Donante: {{ $donante->nombre }}"
                description="Modifique los datos del donante registrado.">
            </x-encabezado-pagina>

            <x-panel :padded="false" class="p-6 sm:p-8">
                <form method="POST" action="{{ route('donantes.actualizar', $donante) }}" class="space-y-6">
                    @csrf
                    @method('PUT')

                    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                        <div>
                            <x-input-label for="tipo_donante" value="Tipo de donante *" />
                            <select id="tipo_donante" name="tipo_donante" required
                                class="mt-1 block w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee"
                                aria-describedby="tipo_donante-error" aria-invalid="{{ $errors->has('tipo_donante') ? 'true' : 'false' }}">
                                @foreach ($tiposDonante as $key => $label)
                                    <option value="{{ $key }}" @selected(old('tipo_donante', $donante->tipo_donante) === $key)>
                                        {{ $label }}
                                    </option>
                                @endforeach
                            </select>
                            <div id="tipo_donante-error">
                                <x-input-error :messages="$errors->get('tipo_donante')" class="mt-2" />
                            </div>
                        </div>

                        <div>
                            <x-input-label for="nombre" value="Nombre o razón social *" />
                            <x-text-input id="nombre" name="nombre" type="text" value="{{ old('nombre', $donante->nombre) }}" class="mt-1 block w-full" required autofocus
                                aria-describedby="nombre-error" aria-invalid="{{ $errors->has('nombre') ? 'true' : 'false' }}" />
                            <div id="nombre-error">
                                <x-input-error :messages="$errors->get('nombre')" class="mt-2" />
                            </div>
                        </div>

                        <div>
                            <x-input-label for="telefono" value="Teléfono" />
                            <x-text-input id="telefono" name="telefono" type="tel" value="{{ old('telefono', $donante->telefono) }}" class="mt-1 block w-full"
                                placeholder="04xx-xxx-xx-xx" aria-describedby="telefono-error" aria-invalid="{{ $errors->has('telefono') ? 'true' : 'false' }}" />
                            <div id="telefono-error">
                                <x-input-error :messages="$errors->get('telefono')" class="mt-2" />
                            </div>
                        </div>

                        <div>
                            <x-input-label for="correo" value="Correo electrónico" />
                            <x-text-input id="correo" name="correo" type="email" value="{{ old('correo', $donante->correo) }}" class="mt-1 block w-full"
                                aria-describedby="correo-error" aria-invalid="{{ $errors->has('correo') ? 'true' : 'false' }}" />
                            <div id="correo-error">
                                <x-input-error :messages="$errors->get('correo')" class="mt-2" />
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-end gap-4 border-t border-line pt-4">
                        <a href="{{ route('donantes.listar') }}"
                            class="inline-flex items-center rounded-md border border-line-strong bg-parchment px-4 py-2 text-xs font-bold uppercase tracking-wider text-coffee shadow-sm transition-colors duration-150 hover:border-coffee hover:bg-surface-muted hover:text-ink focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-parchment">
                            Cancelar
                        </a>

                        <button type="submit"
                            class="inline-flex items-center rounded-md bg-primary px-5 py-2.5 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-parchment active:bg-primary-active">
                            Actualizar Donante
                        </button>
                    </div>
                </form>
            </x-panel>

        </div>
    </div>
</x-app-layout>
