{{-- Barra superior del shell autenticado. Comparte el estado Alpine `sidebarOpen` con layouts/app y layouts/sidebar. --}}
<nav aria-label="Navegación del usuario" class="bg-parchment border-b border-line sticky top-0 z-10">
    <div class="mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex h-16 items-center justify-between gap-4">
            <div class="flex min-w-0 flex-1 items-center gap-3">
                <!-- Hamburguesa: abre el drawer del sidebar en móvil -->
                <button
                    type="button"
                    id="sidebar-toggle"
                    @click="openSidebar()"
                    :aria-expanded="sidebarOpen ? 'true' : 'false'"
                    :aria-label="sidebarOpen ? 'Cerrar menú de navegación' : 'Abrir menú de navegación'"
                    aria-controls="app-sidebar"
                    class="lg:hidden inline-flex shrink-0 items-center justify-center p-2 rounded-md text-muted hover:text-ink hover:bg-surface-muted/60 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-parchment transition duration-150 ease-in-out"
                >
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                </button>

                <!-- Marca institucional visible solo en móvil (en desktop vive en el sidebar) -->
                <a href="{{ route('inicio') }}"
                   class="lg:hidden flex min-w-0 items-center gap-2 rounded-lg font-serif font-bold text-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-parchment">
                    <x-marca-institucional compact :show-affiliation="false" class="min-w-0" />
                </a>

                {{-- Miga de pan integrada en la topbar; en móvil se oculta para no saturar la barra. --}}
                @if (count($breadcrumbTrail ?? []) > 1)
                    <nav aria-label="Migas de pan" class="hidden min-w-0 items-center lg:flex">
                        <ol class="flex min-w-0 items-center gap-2 overflow-hidden text-xs text-muted">
                            @foreach ($breadcrumbTrail as $breadcrumb)
                                <li class="flex min-w-0 items-center gap-2 {{ $loop->last ? 'shrink' : 'shrink-0' }}">
                                    @if ($breadcrumb['url'])
                                        <a href="{{ $breadcrumb['url'] }}"
                                           class="whitespace-nowrap rounded-sm transition hover:text-coffee focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-parchment">
                                            {{ $breadcrumb['label'] }}
                                        </a>
                                    @else
                                        <span aria-current="page" class="truncate font-semibold text-ink">{{ $breadcrumb['label'] }}</span>
                                    @endif

                                    @unless ($loop->last)
                                        <svg class="h-3.5 w-3.5 shrink-0 text-sage" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                                        </svg>
                                    @endunless
                                </li>
                            @endforeach
                        </ol>
                    </nav>
                @endif
            </div>

            <!-- Menú de cuenta -->
            <div class="flex shrink-0 items-center justify-end ms-2 sm:ms-6">
                <x-dropdown align="right" width="48">
                    <x-slot name="trigger">
                        <button
                            type="button"
                            x-ref="trigger"
                            aria-haspopup="true"
                            aria-expanded="false"
                            :aria-expanded="open ? 'true' : 'false'"
                            aria-label="Menú de la cuenta de {{ Auth::user()->primer_nombre }}"
                            class="inline-flex max-w-[11rem] sm:max-w-[16rem] items-center gap-2 rounded-md border border-transparent bg-parchment px-2.5 py-1.5 text-sm font-medium leading-4 text-ink transition duration-150 ease-in-out hover:text-coffee focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-parchment"
                        >
                            <x-avatar-usuario :usuario="Auth::user()" tamano="h-8 w-8">
                                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-primary font-serif text-xs font-bold text-parchment" aria-hidden="true">
                                    {{ Auth::user()->iniciales() }}
                                </span>
                            </x-avatar-usuario>

                            <span class="min-w-0 text-left">
                                <span class="block truncate" title="{{ Auth::user()->primer_nombre }}">{{ Auth::user()->primer_nombre }}</span>
                                <span class="block truncate text-[10px] font-semibold uppercase tracking-wider text-muted">{{ Auth::user()->rol?->nombre ?? 'Sin rol' }}</span>
                            </span>

                            <svg class="h-4 w-4 shrink-0 fill-current" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" aria-hidden="true">
                                <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                            </svg>
                        </button>
                    </x-slot>

                    <x-slot name="content">
                        @if (Auth::user()->tienePermiso('consultar_estado_propio'))
                            <x-dropdown-link :href="route('mi-estado')">
                                {{ __('Mi estado') }}
                            </x-dropdown-link>
                        @endif

                        <x-dropdown-link :href="route('perfil.editar')">
                            {{ __('Perfil') }}
                        </x-dropdown-link>

                        <form method="POST" action="{{ route('logout') }}">
                            @csrf

                            <x-dropdown-link :href="route('logout')"
                                    onclick="event.preventDefault();
                                                this.closest('form').submit();">
                                {{ __('Cerrar Sesión') }}
                            </x-dropdown-link>
                        </form>
                    </x-slot>
                </x-dropdown>
            </div>
        </div>
    </div>
</nav>
