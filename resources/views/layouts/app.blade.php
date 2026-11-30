<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        {{-- Título por página resuelto en AppLayout; respaldo institucional si el layout se renderiza aislado. --}}
        <title>{{ $pageTitle ?? config('app.name') }}</title>

        <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
        <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">

        <!-- Fuentes institucionales (Bunny Fonts) -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700|playfair-display:600,700&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body
        x-data="{
            sidebarOpen: false,
            isDesktop: window.matchMedia('(min-width: 1024px)').matches,
            openSidebar() {
                this.sidebarOpen = true;
                setTimeout(() => document.getElementById('sidebar-close')?.focus(), 0);
            },
            closeSidebar() {
                if (! this.sidebarOpen) {
                    return;
                }

                this.sidebarOpen = false;
                setTimeout(() => document.getElementById('sidebar-toggle')?.focus(), 0);
            },
            syncSidebarViewport(event) {
                this.isDesktop = event.matches;
                if (event.matches) {
                    this.sidebarOpen = false;
                }
            },
            watchSidebarViewport() {
                window.matchMedia('(min-width: 1024px)').addEventListener('change', (event) => this.syncSidebarViewport(event));
            }
        }"
        x-init="watchSidebarViewport()"
        @keydown.escape.window="closeSidebar()"
        :class="{ 'overflow-hidden': sidebarOpen }"
        class="font-sans antialiased bg-paper text-ink"
    >
        <a href="#contenido-principal"
           class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-md focus:bg-primary focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-parchment focus:outline-none focus:ring-2 focus:ring-coffee focus:ring-offset-2 focus:ring-offset-paper">
            Saltar al contenido principal
        </a>

        <div class="min-h-screen bg-paper">
            @include('layouts.sidebar')

            <div class="lg:pl-64 min-h-screen flex flex-col">
                @include('layouts.navigation')

                {{-- Miga de pan global: una única fuente para todo el shell autenticado. --}}
                @if (count($breadcrumbTrail ?? []) > 1)
                    <nav aria-label="Migas de pan" class="border-b border-line bg-parchment">
                        <div class="mx-auto max-w-7xl px-4 py-2 sm:px-6 lg:px-8">
                            <ol class="flex flex-wrap items-center gap-2 text-xs text-muted">
                                @foreach ($breadcrumbTrail as $breadcrumb)
                                    <li class="flex items-center gap-2">
                                        @if ($breadcrumb['url'])
                                            <a href="{{ $breadcrumb['url'] }}"
                                               class="rounded-sm transition hover:text-coffee focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-parchment">
                                                {{ $breadcrumb['label'] }}
                                            </a>
                                        @else
                                            <span aria-current="page" class="font-semibold text-ink">{{ $breadcrumb['label'] }}</span>
                                        @endif

                                        @unless ($loop->last)
                                            <svg class="h-3.5 w-3.5 text-sage" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                                            </svg>
                                        @endunless
                                    </li>
                                @endforeach
                            </ol>
                        </div>
                    </nav>
                @endif

                {{-- Encabezado de página opcional (pergamino cálido) --}}
                @if (isset($header))
                    <header class="bg-guest-parchment border-b border-line shadow-sm">
                        <div class="max-w-7xl mx-auto py-4 px-4 sm:px-6 lg:px-8 font-serif text-ink">
                            {{ $header }}
                        </div>
                    </header>
                @endif

                {{-- El tabindex permite que el enlace "Saltar al contenido" mueva el foco aquí. --}}
                <main id="contenido-principal" tabindex="-1" class="flex-1 focus:outline-none">
                    {{ $slot }}
                </main>
            </div>
        </div>
    </body>
</html>
