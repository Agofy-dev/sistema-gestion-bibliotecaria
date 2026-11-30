<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Biblioteca Literaria Casa Ramos Sucre, casa natal del escritor José Antonio Ramos Sucre en Cumaná. Consulte el catálogo y acceda a los servicios de la biblioteca.">
    <title>Biblioteca Literaria Casa Ramos Sucre</title>

    <!-- Fuentes: esta vista no utiliza un layout compartido -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700|playfair-display:600,700&amp;display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        .font-display {
            font-family: 'Playfair Display', Georgia, 'Times New Roman', serif;
        }
    </style>
</head>
<body class="flex min-h-screen flex-col bg-[#f7f5f0] font-sans text-[#373222] antialiased">
    <a href="#contenido"
        class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:rounded-md focus:bg-[#4a432e] focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-[#faf6ee]">
        Saltar al contenido
    </a>

    <!-- Encabezado institucional -->
    <header class="border-b border-[#e2dcce] bg-[#faf6ee]">
        <div class="mx-auto flex w-full max-w-6xl items-center justify-between gap-3 px-3 py-3 sm:px-6 sm:py-4 lg:px-8">
            <a href="{{ url('/') }}" title="Biblioteca Literaria Casa Ramos Sucre — Inicio"
                class="flex min-w-0 items-center gap-3 rounded-md focus:outline-none focus-visible:ring-2 focus-visible:ring-[#5c3e21] focus-visible:ring-offset-2 focus-visible:ring-offset-[#faf6ee]">
                <img src="{{ asset('images/LOGO-CASA-RAMOS-SUCRE.png') }}" alt="Casa Ramos Sucre"
                    width="1008" height="1041" decoding="async"
                    class="h-12 w-auto shrink-0 rounded-md sm:h-14">
                <span class="hidden min-w-0 sm:block">
                    <span class="block font-display text-sm font-bold leading-tight text-[#373222] lg:text-base">
                        Biblioteca Literaria
                    </span>
                    <span class="mt-0.5 block text-[10px] font-semibold uppercase tracking-[0.18em] text-[#7c735a]">
                        Casa Ramos Sucre
                    </span>
                </span>
            </a>

            @if (Route::has('login'))
                <nav class="flex shrink-0 items-center gap-1.5 sm:gap-2" aria-label="Acceso a la plataforma">
                    @auth
                        <a href="{{ url('/dashboard') }}"
                            class="inline-flex items-center justify-center rounded-lg bg-[#4a432e] px-3 py-2 text-[10px] font-bold uppercase tracking-wider text-[#faf6ee] shadow-sm transition hover:bg-[#373222] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#5c3e21] focus-visible:ring-offset-2 focus-visible:ring-offset-[#faf6ee] active:bg-[#2c281d] sm:px-4 sm:text-xs">
                            Panel
                        </a>
                    @else
                        <a href="{{ route('login') }}"
                            class="inline-flex items-center justify-center rounded-lg border border-[#d1c9b8] bg-[#faf6ee] px-3 py-2 text-[10px] font-bold uppercase tracking-wider text-[#373222] transition hover:border-[#5c3e21] hover:bg-white focus:outline-none focus-visible:ring-2 focus-visible:ring-[#5c3e21] focus-visible:ring-offset-2 focus-visible:ring-offset-[#faf6ee] sm:px-4 sm:text-xs">
                            Iniciar sesión
                        </a>

                        @if (Route::has('register'))
                            <a href="{{ route('register') }}"
                                class="inline-flex items-center justify-center rounded-lg bg-[#4a432e] px-3 py-2 text-[10px] font-bold uppercase tracking-wider text-[#faf6ee] shadow-sm transition hover:bg-[#373222] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#5c3e21] focus-visible:ring-offset-2 focus-visible:ring-offset-[#faf6ee] active:bg-[#2c281d] sm:px-4 sm:text-xs">
                                Regístrate
                            </a>
                        @endif
                    @endauth
                </nav>
            @endif
        </div>
    </header>

    <main id="contenido" class="flex-1">
        <!-- Hero institucional sobre la fachada de la Casa -->
        <section class="relative isolate overflow-hidden border-b border-[#e2dcce]">
            <img src="{{ asset('images/layout-sin-marca-de-agua.png') }}"
                alt="" aria-hidden="true" width="1392" height="752" fetchpriority="high"
                class="absolute inset-0 -z-10 h-full w-full object-cover object-center">

            <div class="absolute inset-0 -z-10 bg-gradient-to-b from-[#faf6ee]/95 via-[#faf6ee]/90 to-[#faf6ee]/70 sm:bg-gradient-to-r sm:from-[#faf6ee] sm:via-[#faf6ee]/95 sm:to-[#faf6ee]/40"
                aria-hidden="true"></div>

            <div class="mx-auto grid w-full max-w-6xl items-center gap-10 px-4 py-12 sm:px-6 sm:py-16 lg:grid-cols-12 lg:gap-14 lg:px-8 lg:py-24">
                <div class="max-w-2xl lg:col-span-7">
                    <div class="flex flex-wrap items-center gap-x-3 gap-y-2">
                        <img src="{{ asset('images/Escudo-UDO.png') }}" alt="Escudo de la Universidad de Oriente"
                            width="1024" height="1024" decoding="async"
                            class="h-8 w-8 shrink-0 object-contain mix-blend-multiply sm:h-9 sm:w-9">
                        <span class="text-[10px] font-bold uppercase tracking-[0.2em] text-[#5c3e21] sm:text-[11px]">
                            Universidad de Oriente · Cumaná
                        </span>
                    </div>

                    <h1 class="mt-5 font-display text-3xl font-bold leading-tight tracking-tight text-[#373222] sm:text-4xl lg:text-5xl">
                        <span class="block">Biblioteca Literaria</span>
                        <span class="mt-1 block text-[#5c3e21]">Casa Ramos Sucre</span>
                    </h1>

                    <p class="mt-5 max-w-xl text-sm leading-relaxed text-[#4a432e] sm:text-base">
                        Un espacio de lectura y memoria en la casa natal del escritor José Antonio Ramos Sucre,
                        en Cumaná, vinculado a la Universidad de Oriente.
                    </p>

                    <p class="mt-3 max-w-xl text-sm leading-relaxed text-[#7c735a]">
                        Consulte el catálogo y realice sus solicitudes de préstamo desde una sola plataforma.
                    </p>

                    <div class="mt-8 flex flex-col gap-3 sm:flex-row sm:flex-wrap">
                        @auth
                            <a href="{{ url('/dashboard') }}"
                                class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#4a432e] px-5 py-3 text-xs font-bold uppercase tracking-widest text-[#faf6ee] shadow-sm transition hover:bg-[#373222] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#5c3e21] focus-visible:ring-offset-2 focus-visible:ring-offset-[#faf6ee] active:bg-[#2c281d]">
                                Ir al panel
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"></path>
                                </svg>
                            </a>
                        @else
                            <a href="{{ route('login') }}"
                                class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#4a432e] px-5 py-3 text-xs font-bold uppercase tracking-widest text-[#faf6ee] shadow-sm transition hover:bg-[#373222] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#5c3e21] focus-visible:ring-offset-2 focus-visible:ring-offset-[#faf6ee] active:bg-[#2c281d]">
                                Ir a la biblioteca
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"></path>
                                </svg>
                            </a>

                            @if (Route::has('register'))
                                <a href="{{ route('register') }}"
                                    class="inline-flex items-center justify-center rounded-lg border border-[#d1c9b8] bg-[#faf6ee]/80 px-5 py-3 text-xs font-bold uppercase tracking-widest text-[#373222] transition hover:border-[#5c3e21] hover:bg-white focus:outline-none focus-visible:ring-2 focus-visible:ring-[#5c3e21] focus-visible:ring-offset-2 focus-visible:ring-offset-[#faf6ee]">
                                    Crear cuenta
                                </a>
                            @endif
                        @endauth
                    </div>

                    <p class="mt-8 flex items-start gap-2 text-xs leading-relaxed text-[#7c735a]">
                        <svg class="mt-0.5 h-4 w-4 shrink-0 text-[#5c3e21]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path>
                        </svg>
                        Calle Sucre Nº 29, frente a la Iglesia Santa Inés · Cumaná
                    </p>
                </div>

                <!-- Retrato de José Antonio Ramos Sucre -->
                <figure class="relative mx-auto w-full max-w-[15rem] sm:max-w-xs lg:col-span-5 lg:max-w-sm">
                    <div class="absolute -inset-2 rounded-2xl border border-[#d1c9b8]/70 bg-[#faf6ee]/50" aria-hidden="true"></div>

                    <div class="relative overflow-hidden rounded-xl border border-[#d1c9b8] bg-[#faf6ee] p-2.5 shadow-xl sm:p-3">
                        <img src="{{ asset('images/Fotografia-Ramos-Sucre.jpg') }}"
                            alt="Retrato de José Antonio Ramos Sucre"
                            width="437" height="550" loading="lazy" decoding="async"
                            class="aspect-[4/5] w-full rounded-lg object-cover object-top">

                        <span class="absolute left-4 top-4 rounded-full bg-[#faf6ee]/95 px-3 py-1 text-[9px] font-bold uppercase tracking-widest text-[#5c3e21] shadow-sm">
                            Casa natal
                        </span>

                        <figcaption class="px-1 pb-1 pt-3 text-center">
                            <p class="font-display text-sm font-semibold text-[#373222] sm:text-base">
                                José Antonio Ramos Sucre
                            </p>
                            <p class="mt-1 text-[10px] font-semibold uppercase tracking-[0.16em] text-[#7c735a]">
                                Escritor venezolano · Cumaná
                            </p>
                        </figcaption>
                    </div>
                </figure>
            </div>
        </section>

        <!-- La Casa y su acervo -->
        <section class="border-b border-[#e2dcce] bg-[#f7f5f0]" aria-labelledby="la-casa">
            <div class="mx-auto w-full max-w-6xl px-4 py-12 sm:px-6 sm:py-16 lg:px-8">
                <div class="max-w-2xl">
                    <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-[#5c3e21] sm:text-[11px]">
                        Casa natal · Cumaná
                    </p>
                    <h2 id="la-casa" class="mt-2 font-display text-2xl font-bold text-[#373222] sm:text-3xl">
                        La Casa y su acervo
                    </h2>
                    <p class="mt-3 text-sm leading-relaxed text-[#7c735a]">
                        La Casa Ramos Sucre es la casa natal del escritor José Antonio Ramos Sucre y sede de una
                        biblioteca literaria vinculada a la Universidad de Oriente.
                    </p>
                </div>

                <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <article class="rounded-xl border border-[#e2dcce] bg-[#faf6ee] p-6 shadow-sm">
                        <span class="inline-flex h-10 w-10 items-center justify-center rounded-lg bg-[#f3edd9] text-[#5c3e21] ring-1 ring-[#e2dcce]">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l9-9 9 9M5 10v10a1 1 0 001 1h4v-6h4v6h4a1 1 0 001-1V10"></path>
                            </svg>
                        </span>
                        <h3 class="mt-4 font-display text-lg font-semibold text-[#373222]">La Casa</h3>
                        <p class="mt-2 text-sm leading-relaxed text-[#7c735a]">
                            Casa natal del escritor José Antonio Ramos Sucre, en la Calle Sucre Nº 29, frente a la
                            Iglesia Santa Inés, Cumaná.
                        </p>
                    </article>

                    <article class="rounded-xl border border-[#e2dcce] bg-[#faf6ee] p-6 shadow-sm">
                        <span class="inline-flex h-10 w-10 items-center justify-center rounded-lg bg-[#f3edd9] text-[#5c3e21] ring-1 ring-[#e2dcce]">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path>
                            </svg>
                        </span>
                        <h3 class="mt-4 font-display text-lg font-semibold text-[#373222]">El acervo</h3>
                        <p class="mt-2 text-sm leading-relaxed text-[#7c735a]">
                            Acervo documental e histórico de la biblioteca literaria, disponible para consulta a
                            través del catálogo de la plataforma.
                        </p>
                    </article>

                    <article class="rounded-xl border border-[#e2dcce] bg-[#faf6ee] p-6 shadow-sm sm:col-span-2 lg:col-span-1">
                        <span class="inline-flex h-10 w-10 items-center justify-center rounded-lg bg-[#f3edd9] text-[#5c3e21] ring-1 ring-[#e2dcce]">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5-9-5-9 5 9 5z"></path>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l6.16-3.422A12.083 12.083 0 0121 16.5a12.083 12.083 0 01-9 4 12.083 12.083 0 01-9-4 12.083 12.083 0 012.84-5.922L12 14z"></path>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14v7"></path>
                            </svg>
                        </span>
                        <h3 class="mt-4 font-display text-lg font-semibold text-[#373222]">La institución</h3>
                        <p class="mt-2 text-sm leading-relaxed text-[#7c735a]">
                            Biblioteca literaria vinculada a la Universidad de Oriente, en Cumaná, dedicada a la
                            lectura y a la memoria de la Casa.
                        </p>
                    </article>
                </div>
            </div>
        </section>
    </main>

    <!-- Pie de página en el flujo normal del documento -->
    <footer class="bg-[#faf6ee]">
        <div class="mx-auto flex w-full max-w-6xl flex-col gap-4 px-4 py-8 sm:flex-row sm:items-center sm:justify-between sm:px-6 lg:px-8">
            <div class="flex items-center gap-3">
                <img src="{{ asset('images/Escudo-UDO.png') }}" alt="Escudo de la Universidad de Oriente"
                    width="1024" height="1024" loading="lazy" decoding="async"
                    class="h-9 w-9 shrink-0 object-contain mix-blend-multiply">
                <div class="min-w-0">
                    <p class="text-xs font-semibold text-[#373222]">Biblioteca Literaria Casa Ramos Sucre</p>
                    <p class="mt-1 text-[11px] leading-relaxed text-[#7c735a]">
                        Calle Sucre Nº 29, frente a la Iglesia Santa Inés · Cumaná
                    </p>
                </div>
            </div>

            <p class="text-[10px] font-semibold uppercase tracking-[0.18em] text-[#7c735a]">
                Universidad de Oriente
            </p>
        </div>
    </footer>
</body>
</html>
