<x-app-layout>
    <div class="min-h-screen bg-paper py-8 sm:py-10">
        <div class="mx-auto max-w-4xl space-y-6 px-4 sm:px-6 lg:px-8">

            <x-page-header
                eyebrow="Infraestructura"
                title="Editar Ubicación: {{ $location->name }}"
                description="Modifique los datos de la ubicación registrada.">
                <x-slot:breadcrumb>
                    <a href="{{ route('locations.index') }}" class="transition hover:text-coffee">Ubicaciones</a>
                    <span aria-hidden="true"> / </span>
                    <a href="{{ route('locations.show', $location) }}" class="transition hover:text-coffee">{{ $location->name }}</a>
                    <span aria-hidden="true"> / </span>
                    <span>Editar</span>
                </x-slot:breadcrumb>
            </x-page-header>

            <x-panel :padded="false" class="p-6 sm:p-8">
                <form method="POST" action="{{ route('locations.update', $location) }}" class="space-y-6">
                    @csrf
                    @method('PUT')

                    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                        <div>
                            <label for="name" class="block text-xs font-bold uppercase tracking-wider text-coffee">Nombre *</label>
                            <x-text-input id="name" name="name" type="text" value="{{ old('name', $location->name) }}" class="mt-1 block w-full" required autofocus />
                            <x-input-error :messages="$errors->get('name')" class="mt-2" />
                        </div>

                        <div>
                            <label for="code" class="block text-xs font-bold uppercase tracking-wider text-coffee">Código *</label>
                            <x-text-input id="code" name="code" type="text" value="{{ old('code', $location->code) }}" class="mt-1 block w-full" required />
                            <x-input-error :messages="$errors->get('code')" class="mt-2" />
                        </div>

                        <div>
                            <label for="status" class="block text-xs font-bold uppercase tracking-wider text-coffee">Estado *</label>
                            <select id="status" name="status" required
                                class="mt-1 block w-full rounded-md border-line-strong bg-parchment text-sm text-ink shadow-sm focus:border-coffee focus:ring-coffee">
                                <option value="1" {{ old('status', $location->status) ? 'selected' : '' }}>Activo</option>
                                <option value="0" {{ old('status', $location->status) ? '' : 'selected' }}>Inactivo</option>
                            </select>
                            <x-input-error :messages="$errors->get('status')" class="mt-2" />
                        </div>
                    </div>

                    <!-- Botones -->
                    <div class="flex items-center justify-end space-x-4 border-t border-line pt-4">
                        <a href="{{ route('locations.index') }}"
                            class="rounded-md border border-line-strong bg-guest-parchment px-4 py-2 text-xs font-semibold uppercase tracking-wider text-primary transition hover:bg-line focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2">
                            Cancelar
                        </a>

                        <button type="submit"
                                class="inline-flex items-center rounded-md bg-primary px-5 py-2.5 text-xs font-semibold uppercase tracking-widest text-parchment shadow transition hover:bg-primary-hover active:bg-primary-active focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2">
                            Actualizar Ubicación
                        </button>
                    </div>
                </form>
            </x-panel>

        </div>
    </div>
</x-app-layout>
