{{-- Sidebar lateral fijo (desktop) + drawer móvil. Requiere el estado Alpine `sidebarOpen` definido en layouts/app. --}}
{{-- `x-cloak` evita que el drawer tape el contenido antes de hidratar; app.css lo desactiva en escritorio. --}}
@php
    // Anillo de foco compartido por todos los controles del shell autenticado.
    $anilloFoco = 'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-paper';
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
        abrirCirculacion: {{ request()->routeIs('lecturas.*', 'mis-lecturas.*', 'solicitudes.*', 'donaciones.*', 'donantes.*', 'incidencias.*', 'reglas-sancion.*', 'sanciones.*') ? 'true' : 'false' }},
        abrirCatalogo: {{ request()->routeIs('catalogo.*', 'libros.*', 'ejemplares.*', 'autores.*', 'categorias-libro.*', 'colecciones-libro.*') ? 'true' : 'false' }},
        abrirAdministracion: {{ request()->routeIs('usuarios.*', 'roles.*', 'permisos.*', 'reportes.*', 'historial.*') ? 'true' : 'false' }}
    }"
    :class="{ '-translate-x-full': ! sidebarOpen }"
    :inert="! isDesktop && ! sidebarOpen"
    x-cloak
    class="w-64 h-screen fixed left-0 top-0 z-30 flex flex-col justify-between bg-paper border-r border-line select-none transform transition-transform duration-200 ease-in-out lg:translate-x-0"
>
    {{-- Encabezado con marca institucional --}}
    <div class="px-5 pt-6 pb-4 pr-9 lg:pr-5 border-b border-line">
        <a href="{{ route('inicio') }}"
           class="flex min-w-0 items-center gap-2 rounded-lg font-serif font-bold text-ink {{ $anilloFoco }}">
            <x-marca-institucional compact class="min-w-0" />
        </a>

        {{-- Cierre visible del drawer (solo móvil). --}}
        <button
            type="button"
            id="sidebar-close"
            @click="closeSidebar()"
            class="lg:hidden absolute right-2 top-2 inline-flex h-8 w-8 items-center justify-center rounded-lg text-muted transition hover:bg-surface-muted/60 hover:text-ink {{ $anilloFoco }}"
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
        <a href="{{ route('inicio') }}"
           @if (request()->routeIs('inicio')) aria-current="page" @endif
           class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm transition-all {{ $anilloFoco }} {{ request()->routeIs('inicio') ? 'bg-surface-muted text-ink font-bold border border-line-strong' : 'text-muted hover:bg-parchment hover:text-ink' }}">
            <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('inicio') ? 'text-coffee' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path>
            </svg>
            <span>Inicio</span>
        </a>

        {{-- Circulación --}}
        @if(Auth::user()->tienePermiso('gestionar_lecturas') || Auth::user()->tienePermiso('leer_en_sala') || Auth::user()->tienePermiso('registrar_donaciones') || Auth::user()->tienePermiso('gestionar_incidencias_sanciones'))
            <div>
                <button type="button"
                    @click="abrirCirculacion = ! abrirCirculacion"
                    :aria-expanded="abrirCirculacion ? 'true' : 'false'"
                    aria-controls="nav-circulacion"
                    class="w-full flex justify-between items-center px-3 py-2.5 rounded-xl cursor-pointer text-sm transition-all {{ $anilloFoco }} {{ request()->routeIs('lecturas.*', 'mis-lecturas.*', 'solicitudes.*', 'donaciones.*', 'donantes.*', 'incidencias.*', 'reglas-sancion.*', 'sanciones.*') ? 'text-ink font-bold' : 'text-muted hover:bg-parchment hover:text-ink' }}">
                    <span class="flex items-center gap-3">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"></path>
                        </svg>
                        <span>Circulación</span>
                    </span>
                    <svg class="w-4 h-4 shrink-0 transition-transform duration-200" :class="abrirCirculacion ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                    </svg>
                </button>
                <div id="nav-circulacion" x-show="abrirCirculacion" x-transition class="mt-1 ml-4 pl-4 space-y-1 border-l border-line">
                    @if(Auth::user()->tienePermiso('gestionar_lecturas'))
                        <a href="{{ route('lecturas.listar') }}"
                           @if (request()->routeIs('lecturas.*')) aria-current="page" @endif
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm transition-all {{ $anilloFoco }} {{ request()->routeIs('lecturas.*') ? 'bg-surface-muted text-ink font-bold border border-line-strong' : 'text-muted hover:bg-parchment hover:text-ink' }}">
                            <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('lecturas.*') ? 'text-coffee' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path>
                            </svg>
                            <span>Lecturas</span>
                        </a>
                    @endif
                    @if(Auth::user()->tienePermiso('gestionar_lecturas'))
                        <a href="{{ route('solicitudes.listar') }}"
                           @if (request()->routeIs('solicitudes.listar', 'solicitudes.mostrar')) aria-current="page" @endif
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm transition-all {{ $anilloFoco }} {{ request()->routeIs('solicitudes.listar', 'solicitudes.mostrar') ? 'bg-surface-muted text-ink font-bold border border-line-strong' : 'text-muted hover:bg-parchment hover:text-ink' }}">
                            <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('solicitudes.listar', 'solicitudes.mostrar') ? 'text-coffee' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                            </svg>
                            <span>Solicitudes</span>
                        </a>
                    @endif
                    @if(Auth::user()->tienePermiso('leer_en_sala'))
                        <a href="{{ route('solicitudes.mias') }}"
                           @if (request()->routeIs('solicitudes.mias', 'solicitudes.mia')) aria-current="page" @endif
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm transition-all {{ $anilloFoco }} {{ request()->routeIs('solicitudes.mias', 'solicitudes.mia') ? 'bg-surface-muted text-ink font-bold border border-line-strong' : 'text-muted hover:bg-parchment hover:text-ink' }}">
                            <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('solicitudes.mias', 'solicitudes.mia') ? 'text-coffee' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 5a2 2 0 012-2h10a2 2 0 012 2v16l-7-3.5L5 21V5z"></path>
                            </svg>
                            <span>Mis solicitudes</span>
                        </a>
                    @endif
                    @if(Auth::user()->tienePermiso('consultar_estado_propio'))
                        <a href="{{ route('mis-lecturas.listar') }}"
                           @if (request()->routeIs('mis-lecturas.*')) aria-current="page" @endif
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm transition-all {{ $anilloFoco }} {{ request()->routeIs('mis-lecturas.*') ? 'bg-surface-muted text-ink font-bold border border-line-strong' : 'text-muted hover:bg-parchment hover:text-ink' }}">
                            <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('mis-lecturas.*') ? 'text-coffee' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path>
                            </svg>
                            <span>Mis lecturas</span>
                        </a>
                    @endif
                    @if(Auth::user()->tienePermiso('registrar_donaciones'))
                        <a href="{{ route('donaciones.listar') }}"
                           @if (request()->routeIs('donaciones.*')) aria-current="page" @endif
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm transition-all {{ $anilloFoco }} {{ request()->routeIs('donaciones.*') ? 'bg-surface-muted text-ink font-bold border border-line-strong' : 'text-muted hover:bg-parchment hover:text-ink' }}">
                            <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('donaciones.*') ? 'text-coffee' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"></path>
                            </svg>
                            <span>Donaciones</span>
                        </a>
                    @endif
                    @if(Auth::user()->tienePermiso('registrar_donaciones'))
                        <a href="{{ route('donantes.listar') }}"
                           @if (request()->routeIs('donantes.*')) aria-current="page" @endif
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm transition-all {{ $anilloFoco }} {{ request()->routeIs('donantes.*') ? 'bg-surface-muted text-ink font-bold border border-line-strong' : 'text-muted hover:bg-parchment hover:text-ink' }}">
                            <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('donantes.*') ? 'text-coffee' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"></path>
                            </svg>
                            <span>Donantes</span>
                        </a>
                    @endif
                    @if(Auth::user()->tienePermiso('gestionar_incidencias_sanciones'))
                        <a href="{{ route('incidencias.listar') }}"
                           @if (request()->routeIs('incidencias.*')) aria-current="page" @endif
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm transition-all {{ $anilloFoco }} {{ request()->routeIs('incidencias.*') ? 'bg-surface-muted text-ink font-bold border border-line-strong' : 'text-muted hover:bg-parchment hover:text-ink' }}">
                            <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('incidencias.*') ? 'text-coffee' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                            <span>Incidencias</span>
                        </a>
                    @endif
                    @if(Auth::user()->tienePermiso('administrar_reglas_sancion'))
                        <a href="{{ route('reglas-sancion.listar') }}"
                           @if (request()->routeIs('reglas-sancion.*')) aria-current="page" @endif
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm transition-all {{ $anilloFoco }} {{ request()->routeIs('reglas-sancion.*') ? 'bg-surface-muted text-ink font-bold border border-line-strong' : 'text-muted hover:bg-parchment hover:text-ink' }}">
                            <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('reglas-sancion.*') ? 'text-coffee' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"></path>
                            </svg>
                            <span>Reglas de sanción</span>
                        </a>
                    @endif
                    @if(Auth::user()->tienePermiso('gestionar_incidencias_sanciones'))
                        <a href="{{ route('sanciones.listar') }}"
                           @if (request()->routeIs('sanciones.*')) aria-current="page" @endif
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm transition-all {{ $anilloFoco }} {{ request()->routeIs('sanciones.*') ? 'bg-surface-muted text-ink font-bold border border-line-strong' : 'text-muted hover:bg-parchment hover:text-ink' }}">
                            <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('sanciones.*') ? 'text-coffee' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                            </svg>
                            <span>Sanciones</span>
                        </a>
                    @endif
                </div>
            </div>
        @endif

        {{-- Acervo y Catálogo --}}
        @if(Auth::user()->tienePermiso('consultar_catalogo') || Auth::user()->tienePermiso('gestionar_libros') || Auth::user()->tienePermiso('gestionar_ejemplares') || Auth::user()->tienePermiso('gestionar_categorias'))
            <div>
                <button type="button"
                    @click="abrirCatalogo = ! abrirCatalogo"
                    :aria-expanded="abrirCatalogo ? 'true' : 'false'"
                    aria-controls="nav-acervo"
                    class="w-full flex justify-between items-center px-3 py-2.5 rounded-xl cursor-pointer text-sm transition-all {{ $anilloFoco }} {{ request()->routeIs('catalogo.*', 'libros.*', 'ejemplares.*', 'autores.*', 'categorias-libro.*', 'colecciones-libro.*') ? 'text-ink font-bold' : 'text-muted hover:bg-parchment hover:text-ink' }}">
                    <span class="flex items-center gap-3">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path>
                        </svg>
                        <span>Acervo y Catálogo</span>
                    </span>
                    <svg class="w-4 h-4 shrink-0 transition-transform duration-200" :class="abrirCatalogo ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                    </svg>
                </button>
                <div id="nav-acervo" x-show="abrirCatalogo" x-transition class="mt-1 ml-4 pl-4 space-y-1 border-l border-line">
                    @if(Auth::user()->tienePermiso('consultar_catalogo'))
                        <a href="{{ route('catalogo.listar') }}"
                           @if (request()->routeIs('catalogo.*')) aria-current="page" @endif
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm transition-all {{ $anilloFoco }} {{ request()->routeIs('catalogo.*') ? 'bg-surface-muted text-ink font-bold border border-line-strong' : 'text-muted hover:bg-parchment hover:text-ink' }}">
                            <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('catalogo.*') ? 'text-coffee' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path>
                            </svg>
                            <span>Catálogo</span>
                        </a>
                    @endif
                    @if(Auth::user()->tienePermiso('gestionar_libros'))
                        <a href="{{ route('libros.listar') }}"
                           @if (request()->routeIs('libros.*')) aria-current="page" @endif
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm transition-all {{ $anilloFoco }} {{ request()->routeIs('libros.*') ? 'bg-surface-muted text-ink font-bold border border-line-strong' : 'text-muted hover:bg-parchment hover:text-ink' }}">
                            <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('libros.*') ? 'text-coffee' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path>
                            </svg>
                            <span>Libros</span>
                        </a>
                    @endif
                    @if(Auth::user()->tienePermiso('gestionar_ejemplares'))
                        <a href="{{ route('ejemplares.listar') }}"
                           @if (request()->routeIs('ejemplares.*')) aria-current="page" @endif
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm transition-all {{ $anilloFoco }} {{ request()->routeIs('ejemplares.*') ? 'bg-surface-muted text-ink font-bold border border-line-strong' : 'text-muted hover:bg-parchment hover:text-ink' }}">
                            <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('ejemplares.*') ? 'text-coffee' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v12a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"></path>
                            </svg>
                            <span>Ejemplares</span>
                        </a>
                    @endif
                    @if(Auth::user()->tienePermiso('gestionar_libros'))
                        <a href="{{ route('autores.listar') }}"
                           @if (request()->routeIs('autores.*')) aria-current="page" @endif
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm transition-all {{ $anilloFoco }} {{ request()->routeIs('autores.*') ? 'bg-surface-muted text-ink font-bold border border-line-strong' : 'text-muted hover:bg-parchment hover:text-ink' }}">
                            <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('autores.*') ? 'text-coffee' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path>
                            </svg>
                            <span>Autores</span>
                        </a>
                    @endif
                    @if(Auth::user()->tienePermiso('gestionar_categorias'))
                        <a href="{{ route('categorias-libro.listar') }}"
                           @if (request()->routeIs('categorias-libro.*')) aria-current="page" @endif
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm transition-all {{ $anilloFoco }} {{ request()->routeIs('categorias-libro.*') ? 'bg-surface-muted text-ink font-bold border border-line-strong' : 'text-muted hover:bg-parchment hover:text-ink' }}">
                            <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('categorias-libro.*') ? 'text-coffee' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"></path>
                            </svg>
                            <span>Categorías</span>
                        </a>
                    @endif
                    @if(Auth::user()->tienePermiso('gestionar_categorias'))
                        <a href="{{ route('colecciones-libro.listar') }}"
                           @if (request()->routeIs('colecciones-libro.*')) aria-current="page" @endif
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm transition-all {{ $anilloFoco }} {{ request()->routeIs('colecciones-libro.*') ? 'bg-surface-muted text-ink font-bold border border-line-strong' : 'text-muted hover:bg-parchment hover:text-ink' }}">
                            <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('colecciones-libro.*') ? 'text-coffee' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path>
                            </svg>
                            <span>Colecciones</span>
                        </a>
                    @endif
                </div>
            </div>
        @endif

        {{-- Administración --}}
        @if(Auth::user()->tienePermiso('gestionar_usuarios') || Auth::user()->tienePermiso('gestionar_roles_usuarios') || Auth::user()->tienePermiso('gestionar_permisos_roles') || Auth::user()->tienePermiso('gestionar_reportes') || Auth::user()->tienePermiso('consultar_historial'))
            <div>
                <button type="button"
                    @click="abrirAdministracion = ! abrirAdministracion"
                    :aria-expanded="abrirAdministracion ? 'true' : 'false'"
                    aria-controls="nav-administracion"
                    class="w-full flex justify-between items-center px-3 py-2.5 rounded-xl cursor-pointer text-sm transition-all {{ $anilloFoco }} {{ request()->routeIs('usuarios.*', 'roles.*', 'permisos.*', 'reportes.*', 'historial.*') ? 'text-ink font-bold' : 'text-muted hover:bg-parchment hover:text-ink' }}">
                    <span class="flex items-center gap-3">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                        </svg>
                        <span>Administración</span>
                    </span>
                    <svg class="w-4 h-4 shrink-0 transition-transform duration-200" :class="abrirAdministracion ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                    </svg>
                </button>
                <div id="nav-administracion" x-show="abrirAdministracion" x-transition class="mt-1 ml-4 pl-4 space-y-1 border-l border-line">
                    @if(Auth::user()->tienePermiso('gestionar_usuarios'))
                        <a href="{{ route('usuarios.listar') }}"
                           @if (request()->routeIs('usuarios.*')) aria-current="page" @endif
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm transition-all {{ $anilloFoco }} {{ request()->routeIs('usuarios.*') ? 'bg-surface-muted text-ink font-bold border border-line-strong' : 'text-muted hover:bg-parchment hover:text-ink' }}">
                            <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('usuarios.*') ? 'text-coffee' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path>
                            </svg>
                            <span>Gestión de Usuarios</span>
                        </a>
                    @endif
                    @if(Auth::user()->tienePermiso('gestionar_roles_usuarios'))
                        <a href="{{ route('roles.listar') }}"
                           @if (request()->routeIs('roles.*')) aria-current="page" @endif
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm transition-all {{ $anilloFoco }} {{ request()->routeIs('roles.*') ? 'bg-surface-muted text-ink font-bold border border-line-strong' : 'text-muted hover:bg-parchment hover:text-ink' }}">
                            <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('roles.*') ? 'text-coffee' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path>
                            </svg>
                            <span>Roles</span>
                        </a>
                    @endif
                    @if(Auth::user()->tienePermiso('gestionar_permisos_roles'))
                        <a href="{{ route('permisos.listar') }}"
                           @if (request()->routeIs('permisos.*')) aria-current="page" @endif
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm transition-all {{ $anilloFoco }} {{ request()->routeIs('permisos.*') ? 'bg-surface-muted text-ink font-bold border border-line-strong' : 'text-muted hover:bg-parchment hover:text-ink' }}">
                            <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('permisos.*') ? 'text-coffee' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"></path>
                            </svg>
                            <span>Permisos</span>
                        </a>
                    @endif
                    @if(Auth::user()->tienePermiso('gestionar_reportes'))
                        <a href="{{ route('reportes.listar') }}"
                           @if (request()->routeIs('reportes.*')) aria-current="page" @endif
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm transition-all {{ $anilloFoco }} {{ request()->routeIs('reportes.*') ? 'bg-surface-muted text-ink font-bold border border-line-strong' : 'text-muted hover:bg-parchment hover:text-ink' }}">
                            <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('reportes.*') ? 'text-coffee' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                            </svg>
                            <span>Reportes</span>
                        </a>
                    @endif
                    @if(Auth::user()->tienePermiso('consultar_historial'))
                        <a href="{{ route('historial.listar') }}"
                           @if (request()->routeIs('historial.*')) aria-current="page" @endif
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm transition-all {{ $anilloFoco }} {{ request()->routeIs('historial.*') ? 'bg-surface-muted text-ink font-bold border border-line-strong' : 'text-muted hover:bg-parchment hover:text-ink' }}">
                            <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('historial.*') ? 'text-coffee' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                            <span>Historial</span>
                        </a>
                    @endif
                </div>
            </div>
        @endif

        {{-- Mi estado (CU-07) --}}
        @if(Auth::user()->tienePermiso('consultar_estado_propio'))
            <a href="{{ route('mi-estado') }}"
               @if (request()->routeIs('mi-estado')) aria-current="page" @endif
               class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm transition-all {{ $anilloFoco }} {{ request()->routeIs('mi-estado') ? 'bg-surface-muted text-ink font-bold border border-line-strong' : 'text-muted hover:bg-parchment hover:text-ink' }}">
                <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('mi-estado') ? 'text-coffee' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                <span>Mi estado</span>
            </a>
        @endif

        {{-- Perfil --}}
        <a href="{{ route('perfil.editar') }}"
           @if (request()->routeIs('perfil.*')) aria-current="page" @endif
           class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm transition-all {{ $anilloFoco }} {{ request()->routeIs('perfil.*') ? 'bg-surface-muted text-ink font-bold border border-line-strong' : 'text-muted hover:bg-parchment hover:text-ink' }}">
            <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('perfil.*') ? 'text-coffee' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
            </svg>
            <span>Perfil</span>
        </a>
    </nav>

    {{-- Pie: tarjeta de cuenta con menú desplegable --}}
    <div class="p-4 border-t border-line">
        @php
            $usuarioPie = auth()->user();
            $esSuperAdminPie = $usuarioPie->tieneRol('super_admin');
            $esBibliotecarioPie = ! $esSuperAdminPie && $usuarioPie->tieneRol('admin');
        @endphp
        <x-dropdown align="left" width="w-56" direction="up">
            <x-slot name="trigger">
                <button
                    type="button"
                    x-ref="trigger"
                    aria-haspopup="true"
                    aria-expanded="false"
                    :aria-expanded="open ? 'true' : 'false'"
                    aria-label="Menú del usuario {{ $usuarioPie->primer_nombre }}"
                    class="w-full flex items-center gap-3 p-3 rounded-xl bg-parchment border border-line transition hover:border-line-strong hover:bg-surface-muted {{ $anilloFoco }}"
                >
                    <x-avatar-usuario :usuario="$usuarioPie" tamano="h-9 w-9">
                        @if($esSuperAdminPie)
                            <span class="flex items-center justify-center w-9 h-9 rounded-full bg-primary text-parchment shrink-0" title="SuperAdmin" aria-hidden="true">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path>
                                </svg>
                            </span>
                        @elseif($esBibliotecarioPie)
                            <span class="flex items-center justify-center w-9 h-9 rounded-full bg-muted text-parchment shrink-0" title="Administrador" aria-hidden="true">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"></path>
                                </svg>
                            </span>
                        @elseif($usuarioPie->rol)
                            <span class="flex items-center justify-center w-9 h-9 rounded-full bg-surface-muted text-ink shrink-0" title="Lector" aria-hidden="true">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                                </svg>
                            </span>
                        @else
                            <span class="flex items-center justify-center w-9 h-9 rounded-full bg-primary text-parchment font-serif font-bold shrink-0">
                                {{ substr($usuarioPie->primer_nombre ?? 'A', 0, 1) }}
                            </span>
                        @endif
                    </x-avatar-usuario>
                    <span class="flex-1 min-w-0 text-left">
                        <span class="block text-sm font-bold text-ink truncate">{{ $usuarioPie->primer_nombre }}</span>
                        <span class="block text-xs text-muted truncate">{{ $usuarioPie->rol?->nombre ?? '—' }}</span>
                    </span>
                    <svg class="w-4 h-4 shrink-0 text-muted" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7"></path>
                    </svg>
                </button>
            </x-slot>

            <x-slot name="content">
                @if ($usuarioPie->tienePermiso('consultar_estado_propio'))
                    <x-dropdown-link :href="route('mi-estado')">
                        Mi estado
                    </x-dropdown-link>
                @endif

                <x-dropdown-link :href="route('perfil.editar')">
                    Perfil
                </x-dropdown-link>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf

                    <button type="submit" class="block w-full px-4 py-2 text-start text-sm leading-5 text-ink transition duration-150 ease-in-out hover:bg-surface-muted focus:bg-surface-muted focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-inset">
                        Cerrar sesión
                    </button>
                </form>
            </x-slot>
        </x-dropdown>
    </div>
</aside>
