<nav x-data="{ open: false }" class="bg-[#faf6ee] border-b border-[#e2dcce]">
    <!-- Primary Navigation Menu -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex">
                <!-- Logo -->
                <div class="shrink-0 flex items-center">
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-2 font-serif font-bold text-[#373222]">
                        <svg class="w-6 h-6 text-[#5c3e21]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path>
                        </svg>
                        <span>Casa Ramos Sucre</span>
                    </a>
                </div>

                <!-- Navigation Links -->
                <div class="hidden space-x-8 sm:-my-px sm:ms-10 sm:flex">
                    <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                        {{ __('Inicio') }}
                    </x-nav-link>

                    @if(Auth::user()->hasPermission('users', 'read'))
                        <x-nav-link :href="route('users.index')" :active="request()->routeIs('users.*')">
                            {{ __('Gestión de Usuarios') }}
                        </x-nav-link>
                    @endif

                    @if(Auth::user()->hasPermission('authors', 'read'))
                        <x-nav-link :href="route('authors.index')" :active="request()->routeIs('authors.*')">
                            {{ __('Autores') }}
                        </x-nav-link>
                    @endif

                    @if(Auth::user()->hasPermission('book_collections', 'read'))
                        <x-nav-link :href="route('book-collections.index')" :active="request()->routeIs('book-collections.*')">
                            {{ __('Colecciones') }}
                        </x-nav-link>
                    @endif

                    @if(Auth::user()->hasPermission('locations', 'read'))
                        <x-nav-link :href="route('locations.index')" :active="request()->routeIs('locations.*')">
                            {{ __('Ubicaciones') }}
                        </x-nav-link>
                    @endif

                    @if(Auth::user()->hasPermission('book_cases', 'read'))
                        <x-nav-link :href="route('book-cases.index')" :active="request()->routeIs('book-cases.*')">
                            {{ __('Estantes') }}
                        </x-nav-link>
                    @endif

                    @if(Auth::user()->hasPermission('donors', 'read'))
                        <x-nav-link :href="route('donors.index')" :active="request()->routeIs('donors.*')">
                            {{ __('Donantes') }}
                        </x-nav-link>
                    @endif

                    @if(Auth::user()->hasPermission('book_categories', 'read'))
                        <x-nav-link :href="route('book-categories.index')" :active="request()->routeIs('book-categories.*')">
                            {{ __('Categorías') }}
                        </x-nav-link>
                    @endif

                    @if(Auth::user()->hasPermission('book_copies', 'read'))
                        <x-nav-link :href="route('book-copies.index')" :active="request()->routeIs('book-copies.*')">
                            {{ __('Ejemplares') }}
                        </x-nav-link>
                    @endif

                    @if(Auth::user()->hasPermission('books', 'read'))
                        <x-nav-link :href="route('books.index')" :active="request()->routeIs('books.*')">
                            {{ __('Libros') }}
                        </x-nav-link>
                    @endif

                    @if(Auth::user()->hasPermission('transactions', 'read'))
                        <x-nav-link :href="route('transactions.index')" :active="request()->routeIs('transactions.*')">
                            {{ __('Transacciones') }}
                        </x-nav-link>
                    @endif

                    @if(Auth::user()->hasPermission('fines', 'index'))
                        <x-nav-link :href="route('fines.index')" :active="request()->routeIs('fines.*')">
                            {{ __('Sanciones') }}
                        </x-nav-link>
                    @endif

                    @if(Auth::user()->hasPermission('roles', 'read'))
                        <x-nav-link :href="route('roles.index')" :active="request()->routeIs('roles.*')">
                            {{ __('Roles') }}
                        </x-nav-link>
                    @endif

                    @if(Auth::user()->hasPermission('permissions', 'read'))
                        <x-nav-link :href="route('permissions.index')" :active="request()->routeIs('permissions.*')">
                            {{ __('Permisos') }}
                        </x-nav-link>
                    @endif
                </div>
            </div>

            <!-- Settings Dropdown -->
            <div class="hidden sm:flex sm:items-center sm:ms-6">
                <x-dropdown align="right" width="48">
                    <x-slot name="trigger">
                        <button class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md text-[#373222] bg-[#faf6ee] hover:text-[#5c3e21] focus:outline-none transition ease-in-out duration-150">
                            <div>{{ Auth::user()->name }}</div>

                            <div class="ms-1">
                                <svg class="fill-current h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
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

            <!-- Hamburger (Mobile) -->
            <div class="-me-2 flex items-center sm:hidden">
                <button @click="open = ! open" class="inline-flex items-center justify-center p-2 rounded-md text-[#7c735a] hover:text-[#373222] hover:bg-[#ebd3bd] focus:outline-none transition duration-150 ease-in-out">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <!-- Responsive Navigation Menu (Mobile) -->
    <div :class="{'block': open, 'hidden': ! open}" class="hidden sm:hidden">
        <div class="pt-2 pb-3 space-y-1">
            <x-responsive-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                {{ __('Inicio') }}
            </x-responsive-nav-link>

            @if(Auth::user()->hasPermission('users', 'read'))
                <x-responsive-nav-link :href="route('users.index')" :active="request()->routeIs('users.*')">
                    {{ __('Gestión de Usuarios') }}
                </x-responsive-nav-link>
            @endif

            @if(Auth::user()->hasPermission('authors', 'read'))
                <x-responsive-nav-link :href="route('authors.index')" :active="request()->routeIs('authors.*')">
                    {{ __('Autores') }}
                </x-responsive-nav-link>
            @endif

            @if(Auth::user()->hasPermission('book_collections', 'read'))
                <x-responsive-nav-link :href="route('book-collections.index')" :active="request()->routeIs('book-collections.*')">
                    {{ __('Colecciones') }}
                </x-responsive-nav-link>
            @endif

            @if(Auth::user()->hasPermission('locations', 'read'))
                <x-responsive-nav-link :href="route('locations.index')" :active="request()->routeIs('locations.*')">
                    {{ __('Ubicaciones') }}
                </x-responsive-nav-link>
            @endif

            @if(Auth::user()->hasPermission('book_cases', 'read'))
                <x-responsive-nav-link :href="route('book-cases.index')" :active="request()->routeIs('book-cases.*')">
                    {{ __('Estantes') }}
                </x-responsive-nav-link>
            @endif

            @if(Auth::user()->hasPermission('donors', 'read'))
                <x-responsive-nav-link :href="route('donors.index')" :active="request()->routeIs('donors.*')">
                    {{ __('Donantes') }}
                </x-responsive-nav-link>
            @endif

            @if(Auth::user()->hasPermission('book_categories', 'read'))
                <x-responsive-nav-link :href="route('book-categories.index')" :active="request()->routeIs('book-categories.*')">
                    {{ __('Categorías') }}
                </x-responsive-nav-link>
            @endif

            @if(Auth::user()->hasPermission('book_copies', 'read'))
                <x-responsive-nav-link :href="route('book-copies.index')" :active="request()->routeIs('book-copies.*')">
                    {{ __('Ejemplares') }}
                </x-responsive-nav-link>
            @endif

            @if(Auth::user()->hasPermission('books', 'read'))
                <x-responsive-nav-link :href="route('books.index')" :active="request()->routeIs('books.*')">
                    {{ __('Libros') }}
                </x-responsive-nav-link>
            @endif

            @if(Auth::user()->hasPermission('transactions', 'read'))
                <x-responsive-nav-link :href="route('transactions.index')" :active="request()->routeIs('transactions.*')">
                    {{ __('Transacciones') }}
                </x-responsive-nav-link>
            @endif

            @if(Auth::user()->hasPermission('fines', 'index'))
                <x-responsive-nav-link :href="route('fines.index')" :active="request()->routeIs('fines.*')">
                    {{ __('Sanciones') }}
                </x-responsive-nav-link>
            @endif

            @if(Auth::user()->hasPermission('roles', 'read'))
                <x-responsive-nav-link :href="route('roles.index')" :active="request()->routeIs('roles.*')">
                    {{ __('Roles') }}
                </x-responsive-nav-link>
            @endif

            @if(Auth::user()->hasPermission('permissions', 'read'))
                <x-responsive-nav-link :href="route('permissions.index')" :active="request()->routeIs('permissions.*')">
                    {{ __('Permisos') }}
                </x-responsive-nav-link>
            @endif
        </div>

        <!-- Responsive Settings Options -->
        <div class="pt-4 pb-1 border-t border-[#e2dcce]">
            <div class="px-4">
                <div class="font-medium text-base text-[#373222]">{{ Auth::user()->name }}</div>
                <div class="font-medium text-sm text-[#7c735a]">{{ Auth::user()->email }}</div>
            </div>

            <div class="mt-3 space-y-1">
                <x-responsive-nav-link :href="route('profile.edit')">
                    {{ __('Perfil') }}
                </x-responsive-nav-link>

                <!-- Authentication -->
                <form method="POST" action="{{ route('logout') }}">
                    @csrf

                    <x-responsive-nav-link :href="route('logout')"
                            onclick="event.preventDefault();
                                        this.closest('form').submit();">
                        {{ __('Cerrar Sesión') }}
                    </x-responsive-nav-link>
                </form>
            </div>
        </div>
    </div>
</nav>