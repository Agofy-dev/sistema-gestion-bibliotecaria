<x-app-layout>
    <div class="min-h-screen bg-paper py-8 sm:py-10">
        <div class="mx-auto max-w-4xl space-y-6 px-4 sm:px-6 lg:px-8">

            <x-encabezado-pagina
                eyebrow="Acervo y catálogo"
                title="Editar Colección: {{ $coleccion->nombre }}"
                description="Modifique los datos de la colección bibliográfica registrada.">
            </x-encabezado-pagina>

            <x-panel>
                <form method="POST" action="{{ route('colecciones-libro.actualizar', $coleccion) }}" class="space-y-6">
                    @csrf
                    @method('PUT')

                    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                        <div>
                            <x-input-label for="nombre" value="Nombre *" />
                            <x-text-input id="nombre" name="nombre" type="text" value="{{ old('nombre', $coleccion->nombre) }}" class="mt-1 block w-full" required autofocus />
                            <x-input-error :messages="$errors->get('nombre')" class="mt-2" />
                        </div>

                        <div class="md:col-span-2">
                            <x-input-label for="descripcion" value="Descripción" />
                            <textarea id="descripcion" name="descripcion" rows="3"
                                    class="mt-1 block w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-coffee"
                                    aria-describedby="descripcion-error" aria-invalid="{{ $errors->has('descripcion') ? 'true' : 'false' }}">{{ old('descripcion', $coleccion->descripcion) }}</textarea>
                            <div id="descripcion-error">
                                <x-input-error :messages="$errors->get('descripcion')" class="mt-2" />
                            </div>
                        </div>

                        <div>
                            <x-input-label for="tipo" value="Tipo de colección" />
                            <x-text-input id="tipo" name="tipo" type="text" value="{{ old('tipo', $coleccion->tipo) }}" class="mt-1 block w-full" />
                            <x-input-error :messages="$errors->get('tipo')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="editorial" value="Editorial" />
                            <x-text-input id="editorial" name="editorial" type="text" value="{{ old('editorial', $coleccion->editorial) }}" class="mt-1 block w-full" />
                            <x-input-error :messages="$errors->get('editorial')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="anio" value="Año" />
                            <x-text-input id="anio" name="anio" type="number" min="1" max="2100" value="{{ old('anio', $coleccion->anio) }}" class="mt-1 block w-full" />
                            <x-input-error :messages="$errors->get('anio')" class="mt-2" />
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-3 border-t border-line pt-4">
                        <a href="{{ route('colecciones-libro.listar') }}"
                           class="inline-flex items-center justify-center rounded-md border border-line-strong bg-parchment px-5 py-2.5 text-xs font-bold uppercase tracking-widest text-coffee shadow-sm transition-colors duration-150 hover:border-coffee hover:bg-surface-muted focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2">
                            Cancelar
                        </a>
                        <button type="submit"
                                class="inline-flex items-center justify-center rounded-md bg-primary px-5 py-2.5 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 active:bg-primary-active">
                            Actualizar Colección
                        </button>
                    </div>
                </form>
            </x-panel>

        </div>
    </div>
</x-app-layout>
