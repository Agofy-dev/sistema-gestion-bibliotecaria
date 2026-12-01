@php
    $selectedPermissions = old('permissions', isset($rule) ? $rule->permissions->pluck('id')->all() : []);
    $currentMeasure = old('tipo_medida', $rule->tipo_medida ?? '');
    $currentSeverity = old('gravedad', $rule->gravedad ?? '');
    $currentActive = old('activa', isset($rule) ? (int) $rule->activa : 1);
@endphp

<form action="{{ $action }}" method="POST" class="space-y-6" x-data="{ measure: '{{ $currentMeasure }}' }">
    @csrf
    @if (($method ?? 'POST') !== 'POST')
        @method($method)
    @endif

    <x-panel title="Datos de la regla" description="La conducta, la gravedad y la medida son obligatorias.">
        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <x-input-label for="conducta" value="Conducta o hecho" />
                <input id="conducta" type="text" name="conducta" required maxlength="255"
                       value="{{ old('conducta', $rule->conducta ?? '') }}"
                       class="mt-1 block w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee" />
                <x-input-error :messages="$errors->get('conducta')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="gravedad" value="Gravedad" />
                <select id="gravedad" name="gravedad" required
                    class="mt-1 block w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee">
                    <option value="">Seleccione…</option>
                    @foreach (\App\Models\SanctionRule::severities() as $value => $label)
                        <option value="{{ $value }}" @selected($currentSeverity === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('gravedad')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="tipo_medida" value="Medida" />
                <select id="tipo_medida" name="tipo_medida" required x-model="measure"
                    class="mt-1 block w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee">
                    <option value="">Seleccione…</option>
                    @foreach (\App\Models\SanctionRule::measures() as $value => $label)
                        <option value="{{ $value }}" @selected($currentMeasure === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('tipo_medida')" class="mt-2" />
            </div>

            <div x-show="measure === '{{ \App\Models\SanctionRule::MEASURE_SUSPENSION_TEMPORAL }}'" x-cloak>
                <x-input-label for="dias_duracion" value="Duración en días" />
                <input id="dias_duracion" type="number" name="dias_duracion" min="1" max="3650"
                       x-bind:required="measure === '{{ \App\Models\SanctionRule::MEASURE_SUSPENSION_TEMPORAL }}'"
                       value="{{ old('dias_duracion', $rule->dias_duracion ?? '') }}"
                       class="mt-1 block w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee" />
                <p class="mt-1 text-xs text-muted">Solo la suspensión temporal usa duración.</p>
                <x-input-error :messages="$errors->get('dias_duracion')" class="mt-2" />
            </div>

            @isset($showActive)
                <div class="sm:col-span-2">
                    <input type="hidden" name="activa" value="0">
                    <label for="activa" class="inline-flex cursor-pointer items-center gap-2 text-sm text-ink">
                        <input id="activa" type="checkbox" name="activa" value="1" @checked((bool) $currentActive)
                               class="rounded border-line-strong text-coffee shadow-sm focus:ring-coffee" />
                        Regla habilitada para aplicar sanciones
                    </label>
                    <x-input-error :messages="$errors->get('activa')" class="mt-2" />
                </div>
            @endisset
        </div>
    </x-panel>

    <x-panel title="Permisos que restringe"
             description="Solo pueden restringirse los cinco permisos de nivel Lector. Una regla sin restricciones es válida y debe quedar explícitamente así.">
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            @foreach ($lectorPermissions as $permission)
                <label for="permission-{{ $permission->id }}"
                       class="flex items-start gap-3 rounded-md border border-line bg-paper px-4 py-3 text-sm text-ink shadow-sm transition hover:border-line-strong">
                    <input id="permission-{{ $permission->id }}" type="checkbox"
                           name="permissions[]" value="{{ $permission->id }}"
                           @checked(in_array($permission->id, array_map('intval', $selectedPermissions), true))
                           class="mt-0.5 rounded border-line-strong text-coffee shadow-sm focus:ring-coffee" />
                    <span>
                        <span class="block font-semibold">{{ $permission->etiqueta() }}</span>
                        <span class="block text-xs text-muted">{{ $permission->descripcion }}</span>
                    </span>
                </label>
            @endforeach
        </div>
        <x-input-error :messages="$errors->get('permissions')" class="mt-2" />
        <x-input-error :messages="$errors->get('permissions.*')" class="mt-2" />
    </x-panel>

    <div class="flex flex-wrap items-center justify-end gap-3">
        <a href="{{ route('sanction-rules.index') }}"
           class="inline-flex items-center justify-center rounded-md border border-line-strong bg-parchment px-4 py-2.5 text-xs font-bold uppercase tracking-widest text-coffee shadow-sm transition-colors duration-150 hover:border-coffee hover:bg-surface-muted">
            Cancelar
        </a>
        <button type="submit"
                class="inline-flex items-center justify-center rounded-md bg-primary px-4 py-2.5 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 active:bg-primary-active">
            {{ $submitLabel }}
        </button>
    </div>
</form>
