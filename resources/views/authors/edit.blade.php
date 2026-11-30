<x-app-layout>
    <div class="min-h-screen bg-paper py-10">
        <div class="mx-auto max-w-4xl space-y-6 px-4 sm:px-6 lg:px-8">

            <x-page-header
                eyebrow="Acervo y catálogo"
                title="Editar autor"
                :description="'Modifique los datos del autor «'.$author->name.'».'">
                @slot('breadcrumb')
                    <a href="{{ route('authors.index') }}"
                        class="inline-flex items-center gap-1.5 text-muted transition-colors duration-150 hover:text-coffee">
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                        </svg>
                        Volver al directorio de autores
                    </a>
                @endslot
            </x-page-header>

            <x-panel>
                <form method="POST" action="{{ route('authors.update', $author) }}" class="space-y-6">
                    @csrf
                    @method('PUT')

                    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                        <div>
                            <label for="name" class="block text-xs font-bold uppercase tracking-wider text-primary">Nombre *</label>
                            <x-text-input id="name" name="name" type="text" value="{{ old('name', $author->name) }}" class="mt-1 block w-full" required autofocus
                                aria-describedby="name-error" aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}" />
                            <div id="name-error">
                                <x-input-error :messages="$errors->get('name')" class="mt-2" />
                            </div>
                        </div>

                        <div>
                            <label for="code" class="block text-xs font-bold uppercase tracking-wider text-primary">Código *</label>
                            <x-text-input id="code" name="code" type="text" value="{{ old('code', $author->code) }}" class="mt-1 block w-full" required
                                aria-describedby="code-error" aria-invalid="{{ $errors->has('code') ? 'true' : 'false' }}" />
                            <div id="code-error">
                                <x-input-error :messages="$errors->get('code')" class="mt-2" />
                            </div>
                        </div>

                        <div>
                            <label for="status" class="block text-xs font-bold uppercase tracking-wider text-primary">Estado *</label>
                            <select id="status" name="status" required
                                class="mt-1 block w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee"
                                aria-describedby="status-error" aria-invalid="{{ $errors->has('status') ? 'true' : 'false' }}">
                                <option value="1" {{ old('status', $author->status) ? 'selected' : '' }}>Activo</option>
                                <option value="0" {{ old('status', $author->status) ? '' : 'selected' }}>Inactivo</option>
                            </select>
                            <div id="status-error">
                                <x-input-error :messages="$errors->get('status')" class="mt-2" />
                            </div>
                        </div>
                    </div>

                    {{-- Botones --}}
                    <div class="flex items-center justify-end gap-4 border-t border-line pt-4">
                        <a href="{{ route('authors.index') }}"
                            class="inline-flex items-center rounded-md border border-line-strong bg-parchment px-4 py-2 text-xs font-bold uppercase tracking-wider text-coffee shadow-sm transition-colors duration-150 hover:border-coffee hover:bg-guest-parchment hover:text-ink focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-parchment">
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
