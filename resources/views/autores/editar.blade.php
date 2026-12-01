<x-app-layout>
    <div class="min-h-screen bg-paper py-10">
        <div class="mx-auto max-w-4xl space-y-6 px-4 sm:px-6 lg:px-8">

            <x-encabezado-pagina
                eyebrow="Acervo y catálogo"
                title="Editar autor"
                :description="'Modifique los datos del autor «'.$autor->nombre.'».'">
            </x-encabezado-pagina>

            <x-panel>
                <form method="POST" action="{{ route('autores.actualizar', $autor) }}" class="space-y-6">
                    @csrf
                    @method('PUT')

                    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                        <div>
                            <label for="nombre" class="block text-xs font-bold uppercase tracking-wider text-primary">Nombre *</label>
                            <x-text-input id="nombre" name="nombre" type="text" value="{{ old('nombre', $autor->nombre) }}" class="mt-1 block w-full" required autofocus
                                aria-describedby="nombre-error" aria-invalid="{{ $errors->has('nombre') ? 'true' : 'false' }}" />
                            <div id="nombre-error">
                                <x-input-error :messages="$errors->get('nombre')" class="mt-2" />
                            </div>
                        </div>
                    </div>

                    {{-- Botones --}}
                    <div class="flex items-center justify-end gap-4 border-t border-line pt-4">
                        <a href="{{ route('autores.listar') }}"
                            class="inline-flex items-center rounded-md border border-line-strong bg-parchment px-4 py-2 text-xs font-bold uppercase tracking-wider text-coffee shadow-sm transition-colors duration-150 hover:border-coffee hover:bg-surface-muted hover:text-ink focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-parchment">
                            Cancelar
                        </a>

                        <button type="submit"
                            class="inline-flex items-center rounded-md bg-primary px-5 py-2.5 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-parchment active:bg-primary-active">
                            Actualizar autor
                        </button>
                    </div>
                </form>
            </x-panel>

        </div>
    </div>
</x-app-layout>
