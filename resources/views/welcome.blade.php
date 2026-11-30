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
</head>
<body class="flex min-h-screen flex-col bg-paper font-sans text-ink antialiased">
    <a href="#contenido"
        class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:rounded-md focus:bg-primary focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-parchment">
        Saltar al contenido
    </a>

    <!-- Encabezado institucional -->
    <header class="border-b border-line bg-parchment">
        <div class="mx-auto flex w-full max-w-6xl items-center justify-between gap-3 px-3 py-3 sm:px-6 sm:py-4 lg:px-8">
            <a href="{{ url('/') }}" title="Biblioteca Literaria Casa Ramos Sucre — Inicio"
                class="flex min-w-0 items-center gap-3 rounded-md focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-parchment">
                {{-- Lockup tipográfico recortado: sin el margen del cuadrado oficial la firma se lee a 48 px. --}}
                <img src="{{ asset('images/optimized/logo-casa-ramos-sucre-recortado.webp') }}" alt="Casa Ramos Sucre"
                    width="256" height="175" decoding="async"
                    class="h-12 w-auto shrink-0 rounded-md sm:h-14">
                <span class="hidden min-w-0 sm:block">
                    <span class="block font-serif text-sm font-bold leading-tight text-ink lg:text-base">
                        Biblioteca Literaria
                    </span>
                    <span class="mt-0.5 block text-[10px] font-semibold uppercase tracking-[0.18em] text-muted">
                        Casa Ramos Sucre
                    </span>
                </span>
            </a>

            @if (Route::has('login'))
                <nav class="flex shrink-0 items-center gap-1.5 sm:gap-2" aria-label="Acceso a la plataforma">
                    @auth
                        <a href="{{ url('/dashboard') }}"
                            class="inline-flex items-center justify-center rounded-lg bg-primary px-3 py-2 text-[10px] font-bold uppercase tracking-wider text-parchment shadow-sm transition hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-parchment active:bg-primary-active sm:px-4 sm:text-xs">
                            Panel
                        </a>
                    @else
                        <a href="{{ route('login') }}"
                            class="inline-flex items-center justify-center rounded-lg border border-line-strong bg-parchment px-3 py-2 text-[10px] font-bold uppercase tracking-wider text-ink transition hover:border-coffee hover:bg-guest-parchment focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-parchment sm:px-4 sm:text-xs">
                            Iniciar sesión
                        </a>

                        @if (Route::has('register'))
                            <a href="{{ route('register') }}"
                                class="inline-flex items-center justify-center rounded-lg bg-primary px-3 py-2 text-[10px] font-bold uppercase tracking-wider text-parchment shadow-sm transition hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-parchment active:bg-primary-active sm:px-4 sm:text-xs">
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
        <section class="relative isolate overflow-hidden border-b border-line">
            <img src="{{ asset('images/optimized/fachada-casa-ramos-sucre.webp') }}"
                alt="" aria-hidden="true" width="1392" height="752" fetchpriority="high"
                class="absolute inset-0 -z-10 h-full w-full object-cover object-center">

            <div class="absolute inset-0 -z-10 bg-gradient-to-b from-parchment/95 via-parchment/90 to-parchment/70 sm:bg-gradient-to-r sm:from-parchment sm:via-parchment/95 sm:to-parchment/40"
                aria-hidden="true"></div>

            <div class="mx-auto grid w-full max-w-6xl items-center gap-10 px-4 py-12 sm:px-6 sm:py-16 lg:grid-cols-12 lg:gap-14 lg:px-8 lg:py-24">
                <div class="max-w-2xl lg:col-span-7">
                    <div class="flex flex-wrap items-center gap-x-3 gap-y-2">
                        <img src="{{ asset('images/optimized/escudo-udo.webp') }}" alt="Escudo de la Universidad de Oriente"
                            width="128" height="128" decoding="async"
                            class="h-8 w-8 shrink-0 object-contain mix-blend-multiply sm:h-9 sm:w-9">
                        <span class="text-[10px] font-bold uppercase tracking-[0.2em] text-coffee sm:text-[11px]">
                            Universidad de Oriente · Cumaná
                        </span>
                    </div>

                    <h1 class="mt-5 font-serif text-3xl font-bold leading-tight tracking-tight text-ink sm:text-4xl lg:text-5xl">
                        <span class="block">Biblioteca Literaria</span>
                        <span class="mt-1 block text-coffee">Casa Ramos Sucre</span>
                    </h1>

                    <p class="mt-5 max-w-xl text-sm leading-relaxed text-primary sm:text-base">
                        Un espacio de lectura y memoria en la casa natal del escritor José Antonio Ramos Sucre,
                        en Cumaná, vinculado a la Universidad de Oriente.
                    </p>

                    <p class="mt-3 max-w-xl text-sm leading-relaxed text-muted">
                        Consulte el catálogo y realice sus solicitudes de préstamo desde una sola plataforma.
                    </p>

                    <div class="mt-8 flex flex-col gap-3 sm:flex-row sm:flex-wrap">
                        @auth
                            <a href="{{ url('/dashboard') }}"
                                class="inline-flex items-center justify-center gap-2 rounded-lg bg-primary px-5 py-3 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-parchment active:bg-primary-active">
                                Ir al panel
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"></path>
                                </svg>
                            </a>
                        @else
                            <a href="{{ route('login') }}"
                                class="inline-flex items-center justify-center gap-2 rounded-lg bg-primary px-5 py-3 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-parchment active:bg-primary-active">
                                Ir a la biblioteca
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"></path>
                                </svg>
                            </a>

                            @if (Route::has('register'))
                                <a href="{{ route('register') }}"
                                    class="inline-flex items-center justify-center rounded-lg border border-line-strong bg-parchment/80 px-5 py-3 text-xs font-bold uppercase tracking-widest text-ink transition hover:border-coffee hover:bg-guest-parchment focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-parchment">
                                    Crear cuenta
                                </a>
                            @endif
                        @endauth
                    </div>

                    <p class="mt-8 flex items-start gap-2 text-xs leading-relaxed text-muted">
                        <svg class="mt-0.5 h-4 w-4 shrink-0 text-coffee" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path>
                        </svg>
                        Calle Sucre Nº 29, frente a la Iglesia Santa Inés · Cumaná
                    </p>
                </div>

                <!-- Retrato de José Antonio Ramos Sucre -->
                <figure class="relative mx-auto w-full max-w-[15rem] sm:max-w-xs lg:col-span-5 lg:max-w-sm">
                    <div class="absolute -inset-2 rounded-2xl border border-line-strong/70 bg-parchment/50" aria-hidden="true"></div>

                    <div class="relative overflow-hidden rounded-xl border border-line-strong bg-parchment p-2.5 shadow-xl sm:p-3">
                        <img src="{{ asset('images/optimized/retrato-ramos-sucre.webp') }}"
                            alt="Retrato de José Antonio Ramos Sucre"
                            width="400" height="504" loading="lazy" decoding="async"
                            class="aspect-[4/5] w-full rounded-lg object-cover object-top">

                        <span class="absolute left-4 top-4 rounded-full bg-parchment/95 px-3 py-1 text-[9px] font-bold uppercase tracking-widest text-coffee shadow-sm">
                            Casa natal
                        </span>

                        <figcaption class="px-1 pb-1 pt-3 text-center">
                            <p class="font-serif text-sm font-semibold text-ink sm:text-base">
                                José Antonio Ramos Sucre
                            </p>
                            <p class="mt-1 text-[10px] font-semibold uppercase tracking-[0.16em] text-muted">
                                Escritor venezolano · Cumaná
                            </p>
                        </figcaption>
                    </div>
                </figure>
            </div>
        </section>

        <!-- La Casa y su acervo -->
        <section class="border-b border-line bg-paper" aria-labelledby="la-casa">
            <div class="mx-auto w-full max-w-6xl px-4 py-12 sm:px-6 sm:py-16 lg:px-8">
                <div class="max-w-2xl">
                    <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-coffee sm:text-[11px]">
                        Casa natal · Cumaná
                    </p>
                    <h2 id="la-casa" class="mt-2 font-serif text-2xl font-bold text-ink sm:text-3xl">
                        La Casa y su acervo
                    </h2>
                    <p class="mt-3 text-sm leading-relaxed text-muted">
                        La Casa Ramos Sucre es la casa natal del escritor José Antonio Ramos Sucre y sede de una
                        biblioteca literaria vinculada a la Universidad de Oriente.
                    </p>
                </div>

                <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <article class="rounded-xl border border-line bg-parchment p-6 shadow-sm">
                        <span class="inline-flex h-10 w-10 items-center justify-center rounded-lg bg-guest-parchment text-coffee ring-1 ring-line">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l9-9 9 9M5 10v10a1 1 0 001 1h4v-6h4v6h4a1 1 0 001-1V10"></path>
                            </svg>
                        </span>
                        <h3 class="mt-4 font-serif text-lg font-semibold text-ink">La Casa</h3>
                        <p class="mt-2 text-sm leading-relaxed text-muted">
                            Casa natal del escritor José Antonio Ramos Sucre, en la Calle Sucre Nº 29, frente a la
                            Iglesia Santa Inés, Cumaná.
                        </p>
                    </article>

                    <article class="rounded-xl border border-line bg-parchment p-6 shadow-sm">
                        <span class="inline-flex h-10 w-10 items-center justify-center rounded-lg bg-guest-parchment text-coffee ring-1 ring-line">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path>
                            </svg>
                        </span>
                        <h3 class="mt-4 font-serif text-lg font-semibold text-ink">El acervo</h3>
                        <p class="mt-2 text-sm leading-relaxed text-muted">
                            Acervo documental e histórico de la biblioteca literaria, disponible para consulta a
                            través del catálogo de la plataforma.
                        </p>
                    </article>

                    <article class="rounded-xl border border-line bg-parchment p-6 shadow-sm sm:col-span-2 lg:col-span-1">
                        <span class="inline-flex h-10 w-10 items-center justify-center rounded-lg bg-guest-parchment text-coffee ring-1 ring-line">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5-9-5-9 5 9 5z"></path>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l6.16-3.422A12.083 12.083 0 0121 16.5a12.083 12.083 0 01-9 4 12.083 12.083 0 01-9-4 12.083 12.083 0 012.84-5.922L12 14z"></path>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14v7"></path>
                            </svg>
                        </span>
                        <h3 class="mt-4 font-serif text-lg font-semibold text-ink">La institución</h3>
                        <p class="mt-2 text-sm leading-relaxed text-muted">
                            Biblioteca literaria vinculada a la Universidad de Oriente, en Cumaná, dedicada a la
                            lectura y a la memoria de la Casa.
                        </p>
                    </article>
                </div>
            </div>
        </section>
    </main>

    <!-- Pie de página en el flujo normal del documento -->
    <footer class="bg-parchment">
        <div class="mx-auto flex w-full max-w-6xl flex-col gap-4 px-4 py-8 sm:flex-row sm:items-center sm:justify-between sm:px-6 lg:px-8">
            <div class="flex items-center gap-3">
                <img src="{{ asset('images/optimized/escudo-udo.webp') }}" alt="Escudo de la Universidad de Oriente"
                    width="128" height="128" loading="lazy" decoding="async"
                    class="h-9 w-9 shrink-0 object-contain mix-blend-multiply">
                <div class="min-w-0">
                    <p class="text-xs font-semibold text-ink">Biblioteca Literaria Casa Ramos Sucre</p>
                    <p class="mt-1 text-[11px] leading-relaxed text-muted">
                        Calle Sucre Nº 29, frente a la Iglesia Santa Inés · Cumaná
                    </p>
                </div>
            </div>

            <p class="text-[10px] font-semibold uppercase tracking-[0.18em] text-muted">
                Universidad de Oriente
            </p>
        </div>
    </footer>
</body>
</html>
