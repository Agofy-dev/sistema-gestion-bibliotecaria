{{-- Barra superior del shell autenticado. Comparte el estado Alpine `sidebarOpen` con layouts/app y layouts/sidebar. --}}
<nav aria-label="Navegación del usuario" class="bg-parchment border-b border-line sticky top-0 z-10">
    <div class="mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex min-w-0 items-center gap-2">
                <!-- Hamburguesa: abre el drawer del sidebar en móvil -->
                <button
                    type="button"
                    id="sidebar-toggle"
                    @click="openSidebar()"
                    :aria-expanded="sidebarOpen ? 'true' : 'false'"
                    :aria-label="sidebarOpen ? 'Cerrar menú de navegación' : 'Abrir menú de navegación'"
                    aria-controls="app-sidebar"
                    class="lg:hidden inline-flex shrink-0 items-center justify-center p-2 rounded-md text-muted hover:text-ink hover:bg-line/60 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-parchment transition duration-150 ease-in-out"
                >
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                </button>

                <!-- Marca institucional visible solo en móvil (en desktop vive en el sidebar) -->
                <a href="{{ route('dashboard') }}"
                   class="lg:hidden flex min-w-0 items-center gap-2 rounded-lg font-serif font-bold text-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-parchment">
                    <x-institutional-brand compact :show-affiliation="false" class="min-w-0" />
                </a>
            </div>

            <!-- Menú de cuenta -->
            <div class="flex shrink-0 items-center ms-2 sm:ms-6">
                <x-dropdown align="right" width="48">
                    <x-slot name="trigger">
                        <button class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md text-ink bg-parchment hover:text-coffee focus:outline-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-parchment transition ease-in-out duration-150">
                            <div>{{ Auth::user()->name }}</div>

                            <div class="ms-1">
                                <svg class="fill-current h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" aria-hidden="true">
                                    <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                </svg>
                            </div>
                        </button>
                    </x-slot>

                    <x-slot name="content">
                        <x-dropdown-link :href="route('profile.edit')">
                            {{ __('Perfil') }}
                        </x-dropdown-link>

                        <!-- Authentication -->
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
