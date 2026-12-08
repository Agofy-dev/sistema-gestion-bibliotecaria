<x-app-layout>
    <div class="min-h-screen bg-paper py-8 sm:py-10"
         x-data="{ nombre: @js(old('nombre')), descripcion: @js(old('descripcion')) }">
        <div class="mx-auto max-w-4xl space-y-6 px-4 sm:px-6 lg:px-8">

            <x-encabezado-pagina
                eyebrow="Acervo y catálogo"
                title="Crear Nueva Categoría"
                description="Complete los campos requeridos para registrar una nueva categoría bibliográfica en la plataforma.">
                <x-slot name="actions">
                    <button type="button"
                            x-on:click="$dispatch('open-modal', 'explorar-categorias')"
                            class="inline-flex items-center gap-2 rounded-md border border-line-strong bg-parchment px-5 py-2.5 text-xs font-bold uppercase tracking-widest text-coffee shadow-sm transition-colors duration-150 hover:border-coffee hover:bg-surface-muted focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M21 21l-4.35-4.35m1.85-5.15a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                        Explorar categorías
                    </button>
                </x-slot>
            </x-encabezado-pagina>

            <x-panel>
                <form method="POST" action="{{ route('categorias-libro.guardar') }}" class="space-y-6">
                    @csrf

                    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                        <div>
                            <x-input-label for="nombre" value="Nombre *" />
                            <x-text-input id="nombre" name="nombre" type="text" value="{{ old('nombre') }}"
                                          x-model="nombre" class="mt-1 block w-full" required autofocus />
                            <x-input-error :messages="$errors->get('nombre')" class="mt-2" />
                        </div>

                        <div class="md:col-span-2">
                            <x-input-label for="descripcion" value="Descripción" />
                            <textarea id="descripcion" name="descripcion" rows="3" x-model="descripcion"
                                    class="mt-1 block w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-coffee"
                                    aria-describedby="descripcion-error" aria-invalid="{{ $errors->has('descripcion') ? 'true' : 'false' }}">{{ old('descripcion') }}</textarea>
                            <div id="descripcion-error">
                                <x-input-error :messages="$errors->get('descripcion')" class="mt-2" />
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-3 border-t border-line pt-4">
                        <a href="{{ route('categorias-libro.listar') }}"
                           class="inline-flex items-center justify-center rounded-md border border-line-strong bg-parchment px-5 py-2.5 text-xs font-bold uppercase tracking-widest text-coffee shadow-sm transition-colors duration-150 hover:border-coffee hover:bg-surface-muted focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2">
                            Cancelar
                        </a>
                        <button type="submit"
                                class="inline-flex items-center justify-center rounded-md bg-primary px-5 py-2.5 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 active:bg-primary-active">
                            Guardar Categoría
                        </button>
                    </div>
                </form>
            </x-panel>

        </div>

        <x-modal name="explorar-categorias" maxWidth="2xl" focusable title="Categorías sugeridas">
            <div class="flex items-start justify-between gap-4 border-b border-line bg-surface-muted px-6 py-4">
                <div>
                    <h2 class="font-serif text-lg font-bold text-primary">Categorías sugeridas</h2>
                    <p class="mt-1 text-sm text-muted">
                        Elija una categoría típica para completar el formulario. Las que ya existen aparecen como registradas.
                    </p>
                </div>
                <button type="button"
                        x-on:click="$dispatch('close-modal', 'explorar-categorias')"
                        aria-label="Cerrar"
                        class="rounded-md p-2 text-coffee transition-colors duration-150 hover:bg-parchment focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="max-h-[70vh] overflow-y-auto p-6">
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    @foreach ($sugerencias as $sugerencia)
                        <button type="button"
                                @disabled($sugerencia['registrada'])
                                x-on:click="nombre = @js($sugerencia['nombre']); descripcion = @js($sugerencia['descripcion']); $dispatch('close-modal', 'explorar-categorias')"
                                class="group rounded-md border border-line-strong bg-paper p-4 text-left shadow-sm transition-colors duration-150 hover:border-coffee hover:bg-surface-muted focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee disabled:cursor-not-allowed disabled:border-line disabled:bg-parchment disabled:opacity-70 disabled:hover:border-line disabled:hover:bg-parchment">
                            <span class="flex items-start justify-between gap-2">
                                <span class="font-serif text-sm font-semibold text-primary">{{ $sugerencia['nombre'] }}</span>
                                @if ($sugerencia['registrada'])
                                    <span class="inline-flex shrink-0 items-center rounded-full border border-warning-line bg-warning-soft px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide text-warning">
                                        Ya registrada
                                    </span>
                                @endif
                            </span>
                            <span class="mt-1 block text-xs text-muted">{{ $sugerencia['descripcion'] }}</span>
                        </button>
                    @endforeach
                </div>
            </div>
        </x-modal>
    </div>
</x-app-layout>
