{{--
    Panel de filtros institucional para formularios GET de listados.

    Mantiene el mismo comportamiento que el formulario original (misma ruta,
    método y nombres de campos) y unifica la presentación: leyenda accesible,
    campos con etiquetas visibles, chips de filtros activos y acciones
    primaria (buscar/filtrar) y secundaria (limpiar).

    Props:
      - accion (string|null): URL del formulario; si se omite, se envía a la URL actual.
      - titulo (string, por defecto «Filtros»): leyenda del fieldset.
      - descripcion (string|null): texto de apoyo bajo la leyenda.
      - boton (string, por defecto «Filtrar»): texto del botón primario de envío.
      - hayFiltros (bool, por defecto false): activa chips y el enlace «Limpiar».
      - limpiar (string|null): URL que descarta los filtros.
      - chips (array, por defecto []): resumen textual de filtros activos.

    Slots:
      - $campos (o slot por defecto): controles del formulario.
      - acciones: acciones adicionales junto al botón primario.
      - resumen: contenido extra en la fila de chips activos.
      - extras: contenido a la derecha de la barra de acciones (p. ej. conteos).
--}}
@props([
    'accion' => null,
    'titulo' => 'Filtros',
    'descripcion' => null,
    'boton' => 'Filtrar',
    'hayFiltros' => false,
    'limpiar' => null,
    'chips' => [],
])

@php
    $chipsActivos = array_values(array_filter((array) $chips, static fn ($chip): bool => $chip !== null && $chip !== ''));
    $mostrarResumen = $hayFiltros && (count($chipsActivos) > 0 || isset($resumen));
@endphp

<section class="overflow-hidden rounded-lg border border-line bg-parchment shadow-sm">
    <form method="GET" @if ($accion) action="{{ $accion }}" @endif
          {{ $attributes->merge(['class' => 'space-y-4 p-4 sm:p-5']) }}>
        <fieldset class="space-y-4">
            <legend class="w-full border-b border-line pb-3">
                <span class="flex items-center gap-2 text-xs font-bold uppercase tracking-[0.18em] text-coffee">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V18l-4 3V14.414a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                    </svg>
                    {{ $titulo }}
                </span>
                @if ($descripcion)
                    <span class="mt-1 block text-sm font-normal normal-case tracking-normal text-muted">
                        {{ $descripcion }}
                    </span>
                @endif
            </legend>

            <div class="space-y-4">
                {{ $campos ?? $slot }}
            </div>
        </fieldset>

        @if ($mostrarResumen)
            <div class="flex flex-wrap items-center gap-2 rounded-md border border-line bg-surface-muted px-3 py-2">
                <span class="text-[0.65rem] font-bold uppercase tracking-wider text-muted">Filtros activos</span>
                @foreach ($chipsActivos as $chip)
                    <span class="inline-flex items-center rounded-full border border-line-strong bg-parchment px-3 py-1 text-xs font-semibold text-ink">
                        {{ $chip }}
                    </span>
                @endforeach
                {{ $resumen ?? '' }}
            </div>
        @endif

        <div class="flex flex-col gap-3 border-t border-line pt-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex flex-wrap items-center gap-2">
                @if ($boton)
                    <button type="submit"
                            class="inline-flex items-center justify-center rounded-md bg-primary px-4 py-2 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-parchment active:bg-primary-active">
                        {{ $boton }}
                    </button>
                @endif

                @if ($hayFiltros && $limpiar)
                    <a href="{{ $limpiar }}"
                       class="inline-flex items-center justify-center rounded-md border border-line-strong bg-parchment px-4 py-2 text-xs font-bold uppercase tracking-widest text-coffee shadow-sm transition-colors duration-150 hover:border-coffee hover:bg-surface-muted hover:text-ink focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-parchment">
                        Limpiar
                    </a>
                @endif

                @isset($acciones)
                    {{ $acciones }}
                @endisset
            </div>

            @isset($extras)
                <div class="flex flex-wrap items-center gap-2 text-xs text-muted">
                    {{ $extras }}
                </div>
            @endisset
        </div>
    </form>
</section>
