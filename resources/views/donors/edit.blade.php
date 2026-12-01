<x-app-layout>
    <div class="min-h-screen bg-paper py-8 sm:py-10">
        <div class="mx-auto max-w-4xl space-y-6 px-4 sm:px-6 lg:px-8">

            <x-page-header
                eyebrow="Administración"
                title="Editar Donante: {{ $donor->name }}"
                description="Modifique los datos del donante registrado.">
            </x-page-header>

            <x-panel :padded="false" class="p-6 sm:p-8">
                <form method="POST" action="{{ route('donors.update', $donor) }}" class="space-y-6">
                    @csrf
                    @method('PUT')

                    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                        <div>
                            <x-input-label for="donor_type" value="Tipo de donante *" />
                            <select id="donor_type" name="donor_type" required
                                class="mt-1 block w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee"
                                aria-describedby="donor_type-error" aria-invalid="{{ $errors->has('donor_type') ? 'true' : 'false' }}">
                                @foreach ($donorTypes as $key => $label)
                                    <option value="{{ $key }}" @selected(old('donor_type', $donor->donor_type) === $key)>
                                        {{ $label }}
                                    </option>
                                @endforeach
                            </select>
                            <div id="donor_type-error">
                                <x-input-error :messages="$errors->get('donor_type')" class="mt-2" />
                            </div>
                        </div>

                        <div>
                            <x-input-label for="name" value="Nombre o razón social *" />
                            <x-text-input id="name" name="name" type="text" value="{{ old('name', $donor->name) }}" class="mt-1 block w-full" required autofocus
                                aria-describedby="name-error" aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}" />
                            <div id="name-error">
                                <x-input-error :messages="$errors->get('name')" class="mt-2" />
                            </div>
                        </div>

                        <div>
                            <x-input-label for="phone" value="Teléfono" />
                            <x-text-input id="phone" name="phone" type="tel" value="{{ old('phone', $donor->phone) }}" class="mt-1 block w-full"
                                placeholder="04xx-xxx-xx-xx" aria-describedby="phone-error" aria-invalid="{{ $errors->has('phone') ? 'true' : 'false' }}" />
                            <div id="phone-error">
                                <x-input-error :messages="$errors->get('phone')" class="mt-2" />
                            </div>
                        </div>

                        <div>
                            <x-input-label for="email" value="Correo electrónico" />
                            <x-text-input id="email" name="email" type="email" value="{{ old('email', $donor->email) }}" class="mt-1 block w-full"
                                aria-describedby="email-error" aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}" />
                            <div id="email-error">
                                <x-input-error :messages="$errors->get('email')" class="mt-2" />
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-end gap-4 border-t border-line pt-4">
                        <a href="{{ route('donors.index') }}"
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
