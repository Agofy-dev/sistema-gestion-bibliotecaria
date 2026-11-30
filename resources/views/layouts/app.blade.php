<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>Biblioteca Literaria Casa Ramos Sucre</title>

        <!-- Favicon institucional (SVG) con respaldo ICO para navegadores antiguos -->
        <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
        <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700|playfair-display:600,700&display=swap" rel="stylesheet" />

        <!-- Scripts -->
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

            <!-- Encabezado de Página (Sepia Cálido) -->
            @if (isset($header))
                <header class="bg-guest-parchment border-b border-line shadow-sm">
                    <div class="max-w-7xl mx-auto py-4 px-4 sm:px-6 lg:px-8 font-serif text-ink">
                        {{ $header }}
                    </div>
                </header>
            @endif

            <!-- Contenido Principal -->
            <main id="contenido-principal" tabindex="-1" class="flex-1 focus:outline-none">
                {{ $slot }}
            </main>
            </div>
        </div>
    </body>
</html>
