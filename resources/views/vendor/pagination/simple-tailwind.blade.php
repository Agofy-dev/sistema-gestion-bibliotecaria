{{--
    Paginación institucional (variante Tailwind simple).

    Sobrescribe `pagination::simple-tailwind` de Laravel conservando el
    paginador, sus URLs y los atributos de accesibilidad; solo adapta la
    presentación y los textos al español.
--}}
@if ($paginator->hasPages())
    @php
        $base = 'inline-flex items-center gap-1.5 border text-sm font-medium leading-5 transition ease-in-out duration-150 focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-parchment';
        $enabled = 'border-line-strong bg-parchment text-coffee hover:border-coffee hover:bg-guest-parchment hover:text-ink';
        $disabled = 'border-line bg-paper text-muted cursor-not-allowed opacity-60';
    @endphp

    <nav role="navigation" aria-label="Paginación"
        class="flex items-center justify-between gap-2">
        @if ($paginator->onFirstPage())
            <span aria-disabled="true" aria-label="Página anterior"
                class="{{ $base }} {{ $disabled }} rounded-md px-4 py-2">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                </svg>
                Anterior
            </span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Página anterior"
                class="{{ $base }} {{ $enabled }} rounded-md px-4 py-2">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                </svg>
                Anterior
            </a>
        @endif

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Página siguiente"
                class="{{ $base }} {{ $enabled }} rounded-md px-4 py-2">
                Siguiente
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                </svg>
            </a>
        @else
            <span aria-disabled="true" aria-label="Página siguiente"
                class="{{ $base }} {{ $disabled }} rounded-md px-4 py-2">
                Siguiente
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                </svg>
            </span>
        @endif
    </nav>
@endif
