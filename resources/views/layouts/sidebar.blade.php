{{-- Sidebar lateral fijo (desktop) + drawer móvil. Requiere el estado Alpine `sidebarOpen` definido en layouts/app. --}}
{{-- `x-cloak` evita que el drawer tape el contenido antes de hidratar; app.css lo desactiva en escritorio. --}}
@php
    // Anillo de foco compartido por todos los controles del shell autenticado.
    $focusRing = 'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-paper';
@endphp

{{-- Velo del drawer: cierra al pulsar fuera. Oculto en desktop. --}}
<div
    x-show="sidebarOpen"
    x-transition.opacity
    @click="closeSidebar()"
    class="fixed inset-0 z-20 bg-primary-active/40 lg:hidden"
    aria-hidden="true"
    x-cloak
></div>

<aside
    id="app-sidebar"
    x-data="{
        openCirculation: {{ request()->routeIs('readings.*', 'donations.*', 'incidents.*', 'sanction-rules.*', 'sanctions.*') ? 'true' : 'false' }},
        openCatalog: {{ request()->routeIs('catalog.*', 'books.*', 'book-copies.*', 'authors.*', 'book-categories.*', 'book-collections.*') ? 'true' : 'false' }},
        openInfra: {{ request()->routeIs('locations.*', 'book-cases.*') ? 'true' : 'false' }},
        openAdmin: {{ request()->routeIs('users.*', 'roles.*', 'permissions.*', 'donors.*', 'reports.*', 'history.*') ? 'true' : 'false' }}
    }"
    :class="{ '-translate-x-full': ! sidebarOpen }"
    :inert="! isDesktop && ! sidebarOpen"
    x-cloak
    class="w-64 h-screen fixed left-0 top-0 z-30 flex flex-col justify-between bg-paper border-r border-line select-none transform transition-transform duration-200 ease-in-out lg:translate-x-0"
>
    {{-- Encabezado con marca institucional --}}
    <div class="px-5 pt-6 pb-4 pr-9 lg:pr-5 border-b border-line">
        <a href="{{ route('dashboard') }}"
           class="flex min-w-0 items-center gap-2 rounded-lg font-serif font-bold text-ink {{ $focusRing }}">
            <x-institutional-brand compact class="min-w-0" />
        </a>

        {{-- Cierre visible del drawer (solo móvil). --}}
        <button
            type="button"
            id="sidebar-close"
            @click="closeSidebar()"
            class="lg:hidden absolute right-2 top-2 inline-flex h-8 w-8 items-center justify-center rounded-lg text-muted transition hover:bg-surface-muted/60 hover:text-ink {{ $focusRing }}"
            aria-label="Cerrar menú de navegación"
        >
            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
            </svg>
        </button>
    </div>

    {{-- Navegación con scroll independiente --}}
    <nav aria-label="Navegación principal" class="flex-1 max-h-[calc(100vh-140px)] overflow-y-auto px-4 py-2 space-y-1">

        {{-- Principal: Inicio (enlace directo) --}}
        <a href="{{ route('dashboard') }}"
           @if (request()->routeIs('dashboard')) aria-current="page" @endif
           class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm transition-all {{ $focusRing }} {{ request()->routeIs('dashboard') ? 'bg-surface-muted text-ink font-bold border border-line-strong' : 'text-muted hover:bg-parchment hover:text-ink' }}">
            <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('dashboard') ? 'text-coffee' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path>
            </svg>
            <span>Inicio</span>
        </a>

        {{-- Circulación --}}
        @if(Auth::user()->hasPermission('manage_readings') || Auth::user()->hasPermission('register_donations') || Auth::user()->hasPermission('manage_incidents_sanctions'))
            <div>
                <button type="button"
                    @click="openCirculation = ! openCirculation"
                    :aria-expanded="openCirculation ? 'true' : 'false'"
                    aria-controls="nav-circulacion"
                    class="w-full flex justify-between items-center px-3 py-2.5 rounded-xl cursor-pointer text-sm transition-all {{ $focusRing }} {{ request()->routeIs('readings.*', 'donations.*', 'incidents.*', 'sanction-rules.*', 'sanctions.*') ? 'text-ink font-bold' : 'text-muted hover:bg-parchment hover:text-ink' }}">
                    <span class="flex items-center gap-3">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"></path>
                        </svg>
                        <span>Circulación</span>
                    </span>
                    <svg class="w-4 h-4 shrink-0 transition-transform duration-200" :class="openCirculation ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                    </svg>
                </button>
                <div id="nav-circulacion" x-show="openCirculation" x-transition class="mt-1 ml-4 pl-4 space-y-1 border-l border-line">
                    @if(Auth::user()->hasPermission('manage_readings'))
                        <a href="{{ route('readings.index') }}"
                           @if (request()->routeIs('readings.*')) aria-current="page" @endif
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm transition-all {{ $focusRing }} {{ request()->routeIs('readings.*') ? 'bg-surface-muted text-ink font-bold border border-line-strong' : 'text-muted hover:bg-parchment hover:text-ink' }}">
                            <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('readings.*') ? 'text-coffee' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path>
                            </svg>
                            <span>Lecturas</span>
                        </a>
                    @endif
                    @if(Auth::user()->hasPermission('register_donations'))
                        <a href="{{ route('donations.index') }}"
                           @if (request()->routeIs('donations.*')) aria-current="page" @endif
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm transition-all {{ $focusRing }} {{ request()->routeIs('donations.*') ? 'bg-surface-muted text-ink font-bold border border-line-strong' : 'text-muted hover:bg-parchment hover:text-ink' }}">
                            <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('donations.*') ? 'text-coffee' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"></path>
                            </svg>
                            <span>Donaciones</span>
                        </a>
                    @endif
                    @if(Auth::user()->hasPermission('manage_incidents_sanctions'))
                        <a href="{{ route('incidents.index') }}"
                           @if (request()->routeIs('incidents.*')) aria-current="page" @endif
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm transition-all {{ $focusRing }} {{ request()->routeIs('incidents.*') ? 'bg-surface-muted text-ink font-bold border border-line-strong' : 'text-muted hover:bg-parchment hover:text-ink' }}">
                            <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('incidents.*') ? 'text-coffee' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                            <span>Incidencias</span>
                        </a>
                    @endif
                    @if(Auth::user()->hasPermission('manage_sanction_rules'))
                        <a href="{{ route('sanction-rules.index') }}"
                           @if (request()->routeIs('sanction-rules.*')) aria-current="page" @endif
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm transition-all {{ $focusRing }} {{ request()->routeIs('sanction-rules.*') ? 'bg-surface-muted text-ink font-bold border border-line-strong' : 'text-muted hover:bg-parchment hover:text-ink' }}">
                            <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('sanction-rules.*') ? 'text-coffee' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"></path>
                            </svg>
                            <span>Reglas de sanción</span>
                        </a>
                    @endif
                    @if(Auth::user()->hasPermission('manage_incidents_sanctions'))
                        <a href="{{ route('sanctions.index') }}"
                           @if (request()->routeIs('sanctions.*')) aria-current="page" @endif
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm transition-all {{ $focusRing }} {{ request()->routeIs('sanctions.*') ? 'bg-surface-muted text-ink font-bold border border-line-strong' : 'text-muted hover:bg-parchment hover:text-ink' }}">
                            <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('sanctions.*') ? 'text-coffee' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                            </svg>
                            <span>Sanciones</span>
                        </a>
                    @endif
                </div>
            </div>
        @endif

        {{-- Acervo y Catálogo --}}
        @if(Auth::user()->hasPermission('consult_catalog') || Auth::user()->hasPermission('manage_books') || Auth::user()->hasPermission('manage_book_copies') || Auth::user()->hasPermission('manage_categories'))
            <div>
                <button type="button"
                    @click="openCatalog = ! openCatalog"
                    :aria-expanded="openCatalog ? 'true' : 'false'"
                    aria-controls="nav-acervo"
                    class="w-full flex justify-between items-center px-3 py-2.5 rounded-xl cursor-pointer text-sm transition-all {{ $focusRing }} {{ request()->routeIs('catalog.*', 'books.*', 'book-copies.*', 'authors.*', 'book-categories.*', 'book-collections.*') ? 'text-ink font-bold' : 'text-muted hover:bg-parchment hover:text-ink' }}">
                    <span class="flex items-center gap-3">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path>
                        </svg>
                        <span>Acervo y Catálogo</span>
                    </span>
                    <svg class="w-4 h-4 shrink-0 transition-transform duration-200" :class="openCatalog ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                    </svg>
                </button>
                <div id="nav-acervo" x-show="openCatalog" x-transition class="mt-1 ml-4 pl-4 space-y-1 border-l border-line">
                    @if(Auth::user()->hasPermission('consult_catalog'))
                        <a href="{{ route('catalog.index') }}"
                           @if (request()->routeIs('catalog.*')) aria-current="page" @endif
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm transition-all {{ $focusRing }} {{ request()->routeIs('catalog.*') ? 'bg-surface-muted text-ink font-bold border border-line-strong' : 'text-muted hover:bg-parchment hover:text-ink' }}">
                            <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('catalog.*') ? 'text-coffee' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path>
                            </svg>
                            <span>Catálogo</span>
                        </a>
                    @endif
                    @if(Auth::user()->hasPermission('manage_books'))
                        <a href="{{ route('books.index') }}"
                           @if (request()->routeIs('books.*')) aria-current="page" @endif
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm transition-all {{ $focusRing }} {{ request()->routeIs('books.*') ? 'bg-surface-muted text-ink font-bold border border-line-strong' : 'text-muted hover:bg-parchment hover:text-ink' }}">
                            <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('books.*') ? 'text-coffee' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path>
                            </svg>
                            <span>Libros</span>
                        </a>
                    @endif
                    @if(Auth::user()->hasPermission('manage_book_copies'))
                        <a href="{{ route('book-copies.index') }}"
                           @if (request()->routeIs('book-copies.*')) aria-current="page" @endif
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm transition-all {{ $focusRing }} {{ request()->routeIs('book-copies.*') ? 'bg-surface-muted text-ink font-bold border border-line-strong' : 'text-muted hover:bg-parchment hover:text-ink' }}">
                            <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('book-copies.*') ? 'text-coffee' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v12a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"></path>
                            </svg>
                            <span>Ejemplares</span>
                        </a>
                    @endif
                    @if(Auth::user()->hasPermission('manage_books'))
                        <a href="{{ route('authors.index') }}"
                           @if (request()->routeIs('authors.*')) aria-current="page" @endif
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm transition-all {{ $focusRing }} {{ request()->routeIs('authors.*') ? 'bg-surface-muted text-ink font-bold border border-line-strong' : 'text-muted hover:bg-parchment hover:text-ink' }}">
                            <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('authors.*') ? 'text-coffee' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path>
                            </svg>
                            <span>Autores</span>
                        </a>
                    @endif
                    @if(Auth::user()->hasPermission('manage_categories'))
                        <a href="{{ route('book-categories.index') }}"
                           @if (request()->routeIs('book-categories.*')) aria-current="page" @endif
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm transition-all {{ $focusRing }} {{ request()->routeIs('book-categories.*') ? 'bg-surface-muted text-ink font-bold border border-line-strong' : 'text-muted hover:bg-parchment hover:text-ink' }}">
                            <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('book-categories.*') ? 'text-coffee' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"></path>
                            </svg>
                            <span>Categorías</span>
                        </a>
                    @endif
                    @if(Auth::user()->hasPermission('manage_categories'))
                        <a href="{{ route('book-collections.index') }}"
                           @if (request()->routeIs('book-collections.*')) aria-current="page" @endif
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm transition-all {{ $focusRing }} {{ request()->routeIs('book-collections.*') ? 'bg-surface-muted text-ink font-bold border border-line-strong' : 'text-muted hover:bg-parchment hover:text-ink' }}">
                            <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('book-collections.*') ? 'text-coffee' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path>
                            </svg>
                            <span>Colecciones</span>
                        </a>
                    @endif
                </div>
            </div>
        @endif

        {{-- Infraestructura --}}
        @if(Auth::user()->hasPermission('manage_book_copies') || Auth::user()->hasPermission('manage_book_copies'))
            <div>
                <button type="button"
                    @click="openInfra = ! openInfra"
                    :aria-expanded="openInfra ? 'true' : 'false'"
                    aria-controls="nav-infraestructura"
                    class="w-full flex justify-between items-center px-3 py-2.5 rounded-xl cursor-pointer text-sm transition-all {{ $focusRing }} {{ request()->routeIs('locations.*', 'book-cases.*') ? 'text-ink font-bold' : 'text-muted hover:bg-parchment hover:text-ink' }}">
                    <span class="flex items-center gap-3">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                        </svg>
                        <span>Infraestructura</span>
                    </span>
                    <svg class="w-4 h-4 shrink-0 transition-transform duration-200" :class="openInfra ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                    </svg>
                </button>
                <div id="nav-infraestructura" x-show="openInfra" x-transition class="mt-1 ml-4 pl-4 space-y-1 border-l border-line">
                    @if(Auth::user()->hasPermission('manage_book_copies'))
                        <a href="{{ route('locations.index') }}"
                           @if (request()->routeIs('locations.*')) aria-current="page" @endif
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm transition-all {{ $focusRing }} {{ request()->routeIs('locations.*') ? 'bg-surface-muted text-ink font-bold border border-line-strong' : 'text-muted hover:bg-parchment hover:text-ink' }}">
                            <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('locations.*') ? 'text-coffee' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path>
                            </svg>
                            <span>Ubicaciones</span>
                        </a>
                    @endif
                    @if(Auth::user()->hasPermission('manage_book_copies'))
                        <a href="{{ route('book-cases.index') }}"
                           @if (request()->routeIs('book-cases.*')) aria-current="page" @endif
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm transition-all {{ $focusRing }} {{ request()->routeIs('book-cases.*') ? 'bg-surface-muted text-ink font-bold border border-line-strong' : 'text-muted hover:bg-parchment hover:text-ink' }}">
                            <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('book-cases.*') ? 'text-coffee' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
                            </svg>
                            <span>Estantes</span>
                        </a>
                    @endif
                </div>
            </div>
        @endif

        {{-- Administración --}}
        @if(Auth::user()->hasPermission('manage_users') || Auth::user()->hasPermission('manage_user_roles') || Auth::user()->hasPermission('manage_role_permissions') || Auth::user()->hasPermission('register_donations') || Auth::user()->hasPermission('manage_reports') || Auth::user()->hasPermission('consult_history'))
            <div>
                <button type="button"
                    @click="openAdmin = ! openAdmin"
                    :aria-expanded="openAdmin ? 'true' : 'false'"
                    aria-controls="nav-administracion"
                    class="w-full flex justify-between items-center px-3 py-2.5 rounded-xl cursor-pointer text-sm transition-all {{ $focusRing }} {{ request()->routeIs('users.*', 'roles.*', 'permissions.*', 'donors.*') ? 'text-ink font-bold' : 'text-muted hover:bg-parchment hover:text-ink' }}">
                    <span class="flex items-center gap-3">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                        </svg>
                        <span>Administración</span>
                    </span>
                    <svg class="w-4 h-4 shrink-0 transition-transform duration-200" :class="openAdmin ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                    </svg>
                </button>
                <div id="nav-administracion" x-show="openAdmin" x-transition class="mt-1 ml-4 pl-4 space-y-1 border-l border-line">
                    @if(Auth::user()->hasPermission('manage_users'))
                        <a href="{{ route('users.index') }}"
                           @if (request()->routeIs('users.*')) aria-current="page" @endif
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm transition-all {{ $focusRing }} {{ request()->routeIs('users.*') ? 'bg-surface-muted text-ink font-bold border border-line-strong' : 'text-muted hover:bg-parchment hover:text-ink' }}">
                            <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('users.*') ? 'text-coffee' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path>
                            </svg>
                            <span>Gestión de Usuarios</span>
                        </a>
                    @endif
                    @if(Auth::user()->hasPermission('manage_user_roles'))
                        <a href="{{ route('roles.index') }}"
                           @if (request()->routeIs('roles.*')) aria-current="page" @endif
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm transition-all {{ $focusRing }} {{ request()->routeIs('roles.*') ? 'bg-surface-muted text-ink font-bold border border-line-strong' : 'text-muted hover:bg-parchment hover:text-ink' }}">
                            <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('roles.*') ? 'text-coffee' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path>
                            </svg>
                            <span>Roles</span>
                        </a>
                    @endif
                    @if(Auth::user()->hasPermission('manage_role_permissions'))
                        <a href="{{ route('permissions.index') }}"
                           @if (request()->routeIs('permissions.*')) aria-current="page" @endif
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm transition-all {{ $focusRing }} {{ request()->routeIs('permissions.*') ? 'bg-surface-muted text-ink font-bold border border-line-strong' : 'text-muted hover:bg-parchment hover:text-ink' }}">
                            <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('permissions.*') ? 'text-coffee' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"></path>
                            </svg>
                            <span>Permisos</span>
                        </a>
                    @endif
                    @if(Auth::user()->hasPermission('manage_reports'))
                        <a href="{{ route('reports.index') }}"
                           @if (request()->routeIs('reports.*')) aria-current="page" @endif
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm transition-all {{ $focusRing }} {{ request()->routeIs('reports.*') ? 'bg-surface-muted text-ink font-bold border border-line-strong' : 'text-muted hover:bg-parchment hover:text-ink' }}">
                            <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('reports.*') ? 'text-coffee' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                            </svg>
                            <span>Reportes</span>
                        </a>
                    @endif
                    @if(Auth::user()->hasPermission('consult_history'))
                        <a href="{{ route('history.index') }}"
                           @if (request()->routeIs('history.*')) aria-current="page" @endif
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm transition-all {{ $focusRing }} {{ request()->routeIs('history.*') ? 'bg-surface-muted text-ink font-bold border border-line-strong' : 'text-muted hover:bg-parchment hover:text-ink' }}">
                            <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('history.*') ? 'text-coffee' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                            <span>Historial</span>
                        </a>
                    @endif
                    @if(Auth::user()->hasPermission('register_donations'))
                        <a href="{{ route('donors.index') }}"
                           @if (request()->routeIs('donors.*')) aria-current="page" @endif
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm transition-all {{ $focusRing }} {{ request()->routeIs('donors.*') ? 'bg-surface-muted text-ink font-bold border border-line-strong' : 'text-muted hover:bg-parchment hover:text-ink' }}">
                            <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('donors.*') ? 'text-coffee' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"></path>
                            </svg>
                            <span>Donantes</span>
                        </a>
                    @endif
                </div>
            </div>
        @endif

        {{-- Mi estado (CU-07) --}}
        @if(Auth::user()->hasPermission('consult_own_status'))
            <a href="{{ route('my-status') }}"
               @if (request()->routeIs('my-status')) aria-current="page" @endif
               class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm transition-all {{ $focusRing }} {{ request()->routeIs('my-status') ? 'bg-surface-muted text-ink font-bold border border-line-strong' : 'text-muted hover:bg-parchment hover:text-ink' }}">
                <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('my-status') ? 'text-coffee' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                <span>Mi estado</span>
            </a>
        @endif

        {{-- Perfil --}}
        <a href="{{ route('profile.edit') }}"
           @if (request()->routeIs('profile.*')) aria-current="page" @endif
           class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm transition-all {{ $focusRing }} {{ request()->routeIs('profile.*') ? 'bg-surface-muted text-ink font-bold border border-line-strong' : 'text-muted hover:bg-parchment hover:text-ink' }}">
            <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('profile.*') ? 'text-coffee' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
            </svg>
            <span>Perfil</span>
        </a>
    </nav>

    {{-- Pie: tarjeta de perfil --}}
    <div class="p-4 border-t border-line">
        @php
            $footerIsSuperAdmin = auth()->user()->hasRole('super_admin');
            $footerIsAdmin = ! $footerIsSuperAdmin && auth()->user()->hasRole('admin');
        @endphp
        <div class="flex items-center gap-3 p-3 rounded-xl bg-parchment border border-line">
            @if($footerIsSuperAdmin)
                <span class="flex items-center justify-center w-9 h-9 rounded-full bg-primary text-parchment shrink-0" title="SuperAdmin" aria-hidden="true">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path>
                    </svg>
                </span>
            @elseif($footerIsAdmin)
                <span class="flex items-center justify-center w-9 h-9 rounded-full bg-muted text-parchment shrink-0" title="Administrador" aria-hidden="true">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"></path>
                    </svg>
                </span>
            @elseif(auth()->user()->role)
                <span class="flex items-center justify-center w-9 h-9 rounded-full bg-surface-muted text-ink shrink-0" title="Lector" aria-hidden="true">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                    </svg>
                </span>
            @else
                <span class="flex items-center justify-center w-9 h-9 rounded-full bg-primary text-parchment font-serif font-bold shrink-0">
                    {{ substr(auth()->user()->name ?? 'A', 0, 1) }}
                </span>
            @endif
            <span class="flex-1 min-w-0">
                <span class="block text-sm font-bold text-ink truncate">{{ auth()->user()->name }}</span>
                <span class="block text-xs text-muted truncate">{{ auth()->user()->role?->name ?? '—' }}</span>
            </span>
            <form method="POST" action="{{ route('logout') }}" class="shrink-0">
                @csrf
                <button type="submit" title="Cerrar Sesión" aria-label="Cerrar sesión" class="flex items-center justify-center w-8 h-8 rounded-lg text-muted hover:text-ink hover:bg-surface-muted/60 transition {{ $focusRing }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                    </svg>
                </button>
            </form>
        </div>
    </div>
</aside>
