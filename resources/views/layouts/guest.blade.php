@props(['title' => null, 'ancho' => 'max-w-[420px]', 'compacta' => false])

@php
    // APP_NAME sigue en "Laravel" en el entorno local; el nombre institucional es la fuente de verdad
    // para el título del documento mientras no se ajuste la configuración.
    $institutionalName = 'Biblioteca Literaria Casa Ramos Sucre';
    $pageTitle = $title ? $title.' · '.$institutionalName : $institutionalName;
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="description" content="Acceso al sistema de gestión de la Biblioteca Literaria Casa Ramos Sucre, casa natal del escritor José Antonio Ramos Sucre en Cumaná, Venezuela.">

        <title>{{ $pageTitle }}</title>

        <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
        <link rel="alternate icon" href="{{ asset('favicon.ico') }}" sizes="any">

        <!-- Fuentes -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700|playfair-display:600,700&display=swap" rel="stylesheet" />

        <!-- Scripts y Estilos (Vite) -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased text-ink bg-parchment">
        <!-- Fondo con la Fachada de la Casa Ramos Sucre -->
        <div class="min-h-screen flex flex-col justify-center items-center bg-cover bg-center bg-no-repeat p-4"
            style="background-image: url('{{ asset('images/optimized/fachada-casa-ramos-sucre.webp') }}');">

            <main class="w-full {{ $ancho }}">

                <!-- Tarjeta Principal -->
                <div class="bg-surface-muted rounded-2xl shadow-2xl p-6 sm:p-7 border border-line">

                    <!-- Navegación hacia la página principal -->
                    <div class="mb-4">
                        <a href="{{ url('/') }}"
                            class="inline-flex items-center gap-2 rounded-md text-sm font-medium text-coffee transition-colors hover:text-ink focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2"
                            title="Volver a la página principal"
                            aria-label="Volver al inicio">
                            <span aria-hidden="true">←</span>
                            <span>Volver al inicio</span>
                        </a>
                    </div>

                    <!-- CONTENIDO DINÁMICO (LOGIN / REGISTRO / RECUPERACIÓN) -->
                    {{ $slot }}

                </div>
            </main>
        </div>
    </body>
</html>
