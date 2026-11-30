<x-app-layout>
    <div class="min-h-screen bg-paper py-8 sm:py-10">
        <div class="mx-auto max-w-4xl space-y-6 px-4 sm:px-6 lg:px-8">

            <x-page-header
                eyebrow="Acervo y catálogo"
                title="Editar Colección: {{ $collection->name }}"
                description="Modifique los datos de la colección bibliográfica registrada.">
                <x-slot name="breadcrumb">
                    <a href="{{ route('book-collections.index') }}" class="transition-colors duration-150 hover:text-coffee focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2">Colecciones</a>
                    <span aria-hidden="true"> / </span>
                    <a href="{{ route('book-collections.show', $collection) }}" class="transition-colors duration-150 hover:text-coffee focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2">#{{ $collection->id }}</a>
                    <span aria-hidden="true"> / </span>
                    <span class="text-coffee">Editar</span>
                </x-slot>
            </x-page-header>

            <x-panel>
                <form method="POST" action="{{ route('book-collections.update', $collection) }}" class="space-y-6">
                    @csrf
                    @method('PUT')

                    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                        <div>
                            <x-input-label for="name" value="Nombre *" />
                            <x-text-input id="name" name="name" type="text" value="{{ old('name', $collection->name) }}" class="mt-1 block w-full" required autofocus />
                            <x-input-error :messages="$errors->get('name')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="code" value="Código *" />
                            <x-text-input id="code" name="code" type="text" value="{{ old('code', $collection->code) }}" class="mt-1 block w-full" required />
                            <x-input-error :messages="$errors->get('code')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="status" value="Estado *" />
                            <select id="status" name="status" required
                                    class="mt-1 block w-full rounded-md border-line-strong bg-parchment text-sm text-ink shadow-sm focus:border-coffee focus:ring-coffee">
                                <option value="1" @selected(old('status', $collection->status))>Activo</option>
                                <option value="0" @selected(! old('status', $collection->status))>Inactivo</option>
                            </select>
                            <x-input-error :messages="$errors->get('status')" class="mt-2" />
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-3 border-t border-line pt-4">
                        <a href="{{ route('book-collections.index') }}"
                           class="inline-flex items-center justify-center rounded-md border border-line-strong bg-parchment px-5 py-2.5 text-xs font-bold uppercase tracking-widest text-coffee shadow-sm transition-colors duration-150 hover:border-coffee hover:bg-guest-parchment focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2">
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
