<x-app-layout>
    @php
        $severityValue = $filters['gravedad'] ?? '';
        $measureValue = $filters['tipo_medida'] ?? '';
        $stateValue = $filters['estado'] ?? '';
        $hasFilters = $severityValue !== '' || $measureValue !== '' || $stateValue !== '';
    @endphp

    <div class="min-h-screen bg-paper py-8 sm:py-10">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">

            @if (session('success'))
                <x-alerta type="success" :message="session('success')" />
            @endif

            <x-encabezado-pagina
                eyebrow="Circulación"
                title="Reglas de sanción"
                description="Catálogo de conductas, gravedad, medida y permisos restringidos. Una regla deshabilitada no puede aplicarse a nuevas sanciones.">
                <x-slot name="actions">
                    <a href="{{ route('sanction-rules.create') }}"
                       class="inline-flex items-center justify-center gap-2 rounded-md bg-primary px-4 py-2.5 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 active:bg-primary-active">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                        </svg>
                        Registrar regla
                    </a>
                </x-slot>
            </x-encabezado-pagina>

            <x-panel>
                <form action="{{ route('sanction-rules.index') }}" method="GET" class="space-y-3">
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                        <div>
                            <label for="rules-gravedad" class="sr-only">Filtrar por gravedad</label>
                            <select id="rules-gravedad" name="gravedad"
                                class="w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee">
                                <option value="">Todas las gravedades</option>
                                @foreach (\App\Models\SanctionRule::severities() as $value => $label)
                                    <option value="{{ $value }}" @selected($severityValue === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="rules-measure" class="sr-only">Filtrar por medida</label>
                            <select id="rules-measure" name="tipo_medida"
                                class="w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee">
                                <option value="">Todas las medidas</option>
                                @foreach (\App\Models\SanctionRule::measures() as $value => $label)
                                    <option value="{{ $value }}" @selected($measureValue === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="rules-state" class="sr-only">Filtrar por estado</label>
                            <select id="rules-state" name="estado"
                                class="w-full rounded-md border-line-strong bg-input text-sm text-ink shadow-sm focus:border-coffee focus:ring-2 focus:ring-coffee">
                                <option value="">Todos los estados</option>
                                <option value="activa" @selected($stateValue === 'activa')>Activas</option>
                                <option value="inactiva" @selected($stateValue === 'inactiva')>Inactivas</option>
                            </select>
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        <button type="submit"
                                class="inline-flex items-center justify-center rounded-md bg-primary px-4 py-2 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 active:bg-primary-active">
                            Filtrar
                        </button>
                        @if ($hasFilters)
                            <a href="{{ route('sanction-rules.index') }}"
                               class="inline-flex items-center justify-center rounded-md border border-line-strong bg-parchment px-4 py-2 text-xs font-bold uppercase tracking-widest text-coffee shadow-sm transition-colors duration-150 hover:border-coffee hover:bg-surface-muted">
                                Limpiar
                            </a>
                        @endif
                    </div>
                </form>
            </x-panel>

            <x-panel :padded="false">
                @if ($rules->isEmpty())
                    <x-estado-vacio
                        title="No hay reglas de sanción"
                        description="Registre la primera regla para habilitar el catálogo sancionatorio del Director.">
                        <x-slot name="action">
                            <a href="{{ route('sanction-rules.create') }}"
                               class="inline-flex items-center justify-center gap-2 rounded-md bg-primary px-4 py-2 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover">
                                Registrar regla
                            </a>
                        </x-slot>
                    </x-estado-vacio>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-line">
                            <thead class="bg-surface-muted">
                                <tr>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-bold uppercase tracking-wider text-coffee">Conducta</th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-bold uppercase tracking-wider text-coffee">Gravedad</th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-bold uppercase tracking-wider text-coffee">Medida</th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-bold uppercase tracking-wider text-coffee">Permisos</th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-bold uppercase tracking-wider text-coffee">Estado</th>
                                    <th scope="col" class="px-6 py-3 text-right text-xs font-bold uppercase tracking-wider text-coffee">Acciones</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line bg-parchment">
                                @foreach ($rules as $rule)
                                    <tr class="transition-colors hover:bg-surface-muted/50">
                                        <td class="px-6 py-4">
                                            <div class="text-sm font-semibold text-ink">{{ $rule->conducta }}</div>
                                            <div class="text-xs text-muted">{{ $rule->sanctions_count }} sanción(es)</div>
                                        </td>
                                        <td class="px-6 py-4">
                                            @php
                                                $severityVariant = match ($rule->gravedad) {
                                                    \App\Models\SanctionRule::SEVERITY_ALTO => 'danger',
                                                    \App\Models\SanctionRule::SEVERITY_MEDIO => 'warning',
                                                    default => 'info',
                                                };
                                            @endphp
                                            <x-etiqueta-estado :variant="$severityVariant">{{ $rule->severityLabel() }}</x-etiqueta-estado>
                                        </td>
                                        <td class="px-6 py-4 text-sm text-ink">
                                            {{ $rule->measureLabel() }}
                                            @if ($rule->dias_duracion !== null)
                                                <span class="text-muted">· {{ $rule->dias_duracion }} días</span>
                                            @endif
                                        </td>
                                        <td class="px-6 py-4 text-xs text-muted">
                                            @forelse ($rule->permissions as $permission)
                                                <span class="mr-1 inline-block">{{ $permission->etiqueta() }}</span>
                                            @empty
                                                Sin restricciones
                                            @endforelse
                                        </td>
                                        <td class="px-6 py-4">
                                            <x-etiqueta-estado :variant="$rule->isActive() ? 'success' : 'neutral'" dot>
                                                {{ $rule->isActive() ? 'Activa' : 'Inactiva' }}
                                            </x-etiqueta-estado>
                                        </td>
                                        <td class="px-6 py-4 text-right">
                                            <x-enlace-accion :href="route('sanction-rules.edit', $rule)" variant="edit">Editar</x-enlace-accion>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="border-t border-line bg-parchment px-6 py-4">
                        {{ $rules->links() }}
                    </div>
                @endif
            </x-panel>
        </div>
    </div>
</x-app-layout>
