@php
    $selectedPermissions = old('permissions', isset($rule) ? $rule->permissions->pluck('id')->all() : []);
    $currentMeasure = old('measure_type', $rule->measure_type ?? '');
    $currentSeverity = old('severity', $rule->severity ?? '');
    $currentActive = old('is_active', isset($rule) ? (int) $rule->is_active : 1);
@endphp

<form action="{{ $action }}" method="POST" class="space-y-6" x-data="{ measure: '{{ $currentMeasure }}' }">
    @csrf
    @if (($method ?? 'POST') !== 'POST')
        @method($method)
    @endif

    <x-panel title="Datos de la regla" description="La conducta, la gravedad y la medida son obligatorias.">
        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <x-input-label for="conduct" value="Conducta o hecho" />
                <input id="conduct" type="text" name="conduct" required maxlength="255"
                       value="{{ old('conduct', $rule->conduct ?? '') }}"
                       class="mt-1 block w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee" />
                <x-input-error :messages="$errors->get('conduct')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="severity" value="Gravedad" />
                <select id="severity" name="severity" required
                    class="mt-1 block w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee">
                    <option value="">Seleccione…</option>
                    @foreach (\App\Models\SanctionRule::severities() as $value => $label)
                        <option value="{{ $value }}" @selected($currentSeverity === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('severity')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="measure_type" value="Medida" />
                <select id="measure_type" name="measure_type" required x-model="measure"
                    class="mt-1 block w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee">
                    <option value="">Seleccione…</option>
                    @foreach (\App\Models\SanctionRule::measures() as $value => $label)
                        <option value="{{ $value }}" @selected($currentMeasure === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('measure_type')" class="mt-2" />
            </div>

            <div x-show="measure === '{{ \App\Models\SanctionRule::MEASURE_SUSPENSION_TEMPORAL }}'" x-cloak>
                <x-input-label for="duration_days" value="Duración en días" />
                <input id="duration_days" type="number" name="duration_days" min="1" max="3650"
                       x-bind:required="measure === '{{ \App\Models\SanctionRule::MEASURE_SUSPENSION_TEMPORAL }}'"
                       value="{{ old('duration_days', $rule->duration_days ?? '') }}"
                       class="mt-1 block w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee" />
                <p class="mt-1 text-xs text-muted">Solo la suspensión temporal usa duración.</p>
                <x-input-error :messages="$errors->get('duration_days')" class="mt-2" />
            </div>

            @isset($showActive)
                <div class="sm:col-span-2">
                    <input type="hidden" name="is_active" value="0">
                    <label for="is_active" class="inline-flex cursor-pointer items-center gap-2 text-sm text-ink">
                        <input id="is_active" type="checkbox" name="is_active" value="1" @checked((bool) $currentActive)
                               class="rounded border-line-strong text-coffee shadow-sm focus:ring-coffee" />
                        Regla habilitada para aplicar sanciones
                    </label>
                    <x-input-error :messages="$errors->get('is_active')" class="mt-2" />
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
                        <span class="block font-semibold">{{ $permission->label() }}</span>
                        <span class="block text-xs text-muted">{{ $permission->description }}</span>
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
