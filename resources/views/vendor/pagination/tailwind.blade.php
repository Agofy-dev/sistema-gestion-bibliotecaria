{{--
    Paginación institucional (variante Tailwind completa).

    Sobrescribe `pagination::tailwind` de Laravel manteniendo intactos los datos
    del paginador ($paginator, $elements), las URLs con query string y los
    atributos de accesibilidad. Solo cambia la presentación y los textos al
    español de la Casa Ramos Sucre.
--}}
@if ($paginator->hasPages())
    @php
        $base = 'inline-flex items-center justify-center border text-sm font-medium leading-5 transition ease-in-out duration-150 focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-parchment';
        $enabled = 'border-line-strong bg-parchment text-coffee hover:border-coffee hover:bg-guest-parchment hover:text-ink';
        $disabled = 'border-line bg-paper text-muted cursor-not-allowed opacity-60';
    @endphp

    <nav role="navigation" aria-label="Paginación">
        {{-- Versión móvil: solo anterior / siguiente --}}
        <div class="flex items-center justify-between gap-2 sm:hidden">
            @if ($paginator->onFirstPage())
                <span aria-disabled="true" class="{{ $base }} {{ $disabled }} rounded-md px-4 py-2">
                    Anterior
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev"
                    class="{{ $base }} {{ $enabled }} rounded-md px-4 py-2">
                    Anterior
                </a>
            @endif

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next"
                    class="{{ $base }} {{ $enabled }} rounded-md px-4 py-2">
                    Siguiente
                </a>
            @else
                <span aria-disabled="true" class="{{ $base }} {{ $disabled }} rounded-md px-4 py-2">
                    Siguiente
                </span>
            @endif
        </div>

        {{-- Versión de escritorio: resumen + números de página --}}
        <div class="hidden sm:flex sm:flex-1 sm:items-center sm:justify-between sm:gap-4">
            <p class="text-sm leading-5 text-muted">
                Mostrando
                @if ($paginator->firstItem())
                    <span class="font-semibold text-ink">{{ number_format($paginator->firstItem(), 0, ',', '.') }}</span>
                    a
                    <span class="font-semibold text-ink">{{ number_format($paginator->lastItem(), 0, ',', '.') }}</span>
                @else
                    <span class="font-semibold text-ink">{{ number_format($paginator->count(), 0, ',', '.') }}</span>
                @endif
                de
                <span class="font-semibold text-ink">{{ number_format($paginator->total(), 0, ',', '.') }}</span>
                resultados
            </p>

            <div>
                <span class="inline-flex items-center gap-1">
                    {{-- Enlace a la página anterior --}}
                    @if ($paginator->onFirstPage())
                        <span aria-disabled="true" aria-label="Página anterior">
                            <span class="{{ $base }} {{ $disabled }} h-9 w-9 rounded-md" aria-hidden="true">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                                </svg>
                            </span>
                        </span>
                    @else
                        <a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Página anterior"
                            class="{{ $base }} {{ $enabled }} h-9 w-9 rounded-md">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                            </svg>
                        </a>
                    @endif

                    {{-- Elementos de paginación --}}
                    @foreach ($elements as $element)
                        {{-- Separador de elipsis --}}
                        @if (is_string($element))
                            <span aria-hidden="true" class="inline-flex h-9 min-w-[2.25rem] items-center justify-center px-2 text-sm font-medium text-muted">
                                {{ $element }}
                            </span>
                        @endif

                        {{-- Enlaces numéricos --}}
                        @if (is_array($element))
                            @foreach ($element as $page => $url)
                                @if ($page == $paginator->currentPage())
                                    <span aria-current="page">
                                        <span class="inline-flex h-9 min-w-[2.25rem] items-center justify-center rounded-md border border-coffee bg-primary px-3 text-sm font-semibold leading-5 text-parchment">
                                            {{ $page }}
                                        </span>
                                    </span>
                                @else
                                    <a href="{{ $url }}" aria-label="Ir a la página {{ $page }}"
                                        class="{{ $base }} {{ $enabled }} h-9 min-w-[2.25rem] rounded-md px-3">
                                        {{ $page }}
                                    </a>
                                @endif
                            @endforeach
                        @endif
                    @endforeach

                    {{-- Enlace a la página siguiente --}}
                    @if ($paginator->hasMorePages())
                        <a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Página siguiente"
                            class="{{ $base }} {{ $enabled }} h-9 w-9 rounded-md">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                            </svg>
                        </a>
                    @else
                        <span aria-disabled="true" aria-label="Página siguiente">
                            <span class="{{ $base }} {{ $disabled }} h-9 w-9 rounded-md" aria-hidden="true">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                                </svg>
                            </span>
                        </span>
                    @endif
                </span>
            </div>
        </div>
    </nav>
@endif
