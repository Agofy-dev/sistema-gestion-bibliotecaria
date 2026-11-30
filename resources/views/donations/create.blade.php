<x-app-layout>
    <div class="min-h-screen bg-paper py-8 sm:py-10">
        <div class="mx-auto max-w-4xl space-y-6 px-4 sm:px-6 lg:px-8">

            <x-page-header
                eyebrow="Circulación"
                title="Registrar donación"
                description="Documente la donación recibida. El Director decidirá su aceptación o rechazo.">
            </x-page-header>

            @if ($donors->isEmpty())
                <x-panel>
                    <x-empty-state
                        title="No hay donantes registrados"
                        description="Antes de registrar una donación debe existir el donante que la realiza.">
                        <x-slot name="action">
                            <a href="{{ route('donors.create') }}"
                               class="inline-flex items-center justify-center gap-2 rounded-md bg-primary px-4 py-2 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 active:bg-primary-active">
                                Registrar donante
                            </a>
                        </x-slot>
                    </x-empty-state>
                </x-panel>
            @else
                <x-panel>
                    <form method="POST" action="{{ route('donations.store') }}" class="space-y-6"
                          x-data="{ donationType: {{ \Illuminate\Support\Js::from(old('donation_type', \App\Models\Donation::TYPE_BIBLIOGRAFICA)) }} }">
                        @csrf

                        <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                            <div>
                                <x-input-label for="donor_id" value="Donante *" />
                                <select id="donor_id" name="donor_id" required
                                    class="mt-1 block w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee"
                                    aria-describedby="donor_id-error" aria-invalid="{{ $errors->has('donor_id') ? 'true' : 'false' }}">
                                    <option value="">Seleccione un donante</option>
                                    @foreach ($donors as $donor)
                                        <option value="{{ $donor->id }}" @selected(old('donor_id') == $donor->id)>
                                            {{ $donor->name }} — {{ \App\Models\Donor::types()[$donor->donor_type] ?? $donor->donor_type }}
                                        </option>
                                    @endforeach
                                </select>
                                <div id="donor_id-error">
                                    <x-input-error :messages="$errors->get('donor_id')" class="mt-2" />
                                </div>
                            </div>

                            <div>
                                <x-input-label for="donation_type" value="Tipo de donación *" />
                                <select id="donation_type" name="donation_type" required x-model="donationType"
                                    class="mt-1 block w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee"
                                    aria-describedby="donation_type-error" aria-invalid="{{ $errors->has('donation_type') ? 'true' : 'false' }}">
                                    @foreach ($donationTypes as $key => $label)
                                        <option value="{{ $key }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                                <div id="donation_type-error">
                                    <x-input-error :messages="$errors->get('donation_type')" class="mt-2" />
                                </div>
                            </div>

                            <div>
                                <x-input-label for="received_at" value="Fecha de recepción *" />
                                <x-text-input id="received_at" name="received_at" type="date"
                                    value="{{ old('received_at', now()->format('Y-m-d')) }}" class="mt-1 block w-full" required
                                    aria-describedby="received_at-error" aria-invalid="{{ $errors->has('received_at') ? 'true' : 'false' }}" />
                                <div id="received_at-error">
                                    <x-input-error :messages="$errors->get('received_at')" class="mt-2" />
                                </div>
                            </div>

                            <div>
                                <x-input-label for="description" value="Descripción de lo recibido *" />
                                <textarea id="description" name="description" rows="3" required
                                    class="mt-1 block w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm placeholder:text-muted focus:border-coffee focus:ring-2 focus:ring-coffee"
                                    placeholder="Detalle general de los libros, artículos o aporte recibido..."
                                    aria-describedby="description-error" aria-invalid="{{ $errors->has('description') ? 'true' : 'false' }}">{{ old('description') }}</textarea>
                                <div id="description-error">
                                    <x-input-error :messages="$errors->get('description')" class="mt-2" />
                                </div>
                            </div>
                        </div>

                        <div x-show="donationType === '{{ \App\Models\Donation::TYPE_MONETARIA }}'" x-cloak
                             class="grid grid-cols-1 gap-6 rounded-md border border-line bg-surface-muted/60 p-4 md:grid-cols-2">
                            <div>
                                <x-input-label for="amount" value="Importe *" />
                                <x-text-input id="amount" name="amount" type="number" step="0.01" min="0.01"
                                    value="{{ old('amount') }}" class="mt-1 block w-full"
                                    x-bind:required="donationType === '{{ \App\Models\Donation::TYPE_MONETARIA }}'"
                                    aria-describedby="amount-error" aria-invalid="{{ $errors->has('amount') ? 'true' : 'false' }}" />
                                <div id="amount-error">
                                    <x-input-error :messages="$errors->get('amount')" class="mt-2" />
                                </div>
                            </div>
                            <div>
                                <x-input-label for="currency" value="Moneda *" />
                                <select id="currency" name="currency"
                                    class="mt-1 block w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee"
                                    x-bind:required="donationType === '{{ \App\Models\Donation::TYPE_MONETARIA }}'"
                                    aria-describedby="currency-error" aria-invalid="{{ $errors->has('currency') ? 'true' : 'false' }}">
                                    <option value="">Seleccione una moneda</option>
                                    @foreach ($currencies as $key => $label)
                                        <option value="{{ $key }}" @selected(old('currency') === $key)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                <div id="currency-error">
                                    <x-input-error :messages="$errors->get('currency')" class="mt-2" />
                                </div>
                            </div>
                        </div>

                        <div>
                            <x-input-label for="observations" value="Observaciones" />
                            <textarea id="observations" name="observations" rows="2"
                                class="mt-1 block w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm placeholder:text-muted focus:border-coffee focus:ring-2 focus:ring-coffee"
                                placeholder="Notas adicionales sobre la entrega..."
                                aria-describedby="observations-error" aria-invalid="{{ $errors->has('observations') ? 'true' : 'false' }}">{{ old('observations') }}</textarea>
                            <div id="observations-error">
                                <x-input-error :messages="$errors->get('observations')" class="mt-2" />
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center justify-end gap-4 border-t border-line pt-4">
                            <a href="{{ route('donations.index') }}"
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
