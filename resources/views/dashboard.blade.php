<x-app-layout>
    <div class="min-h-screen bg-[#f7f5f0] py-8 sm:py-10">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">

            {{-- Alertas de sesión --}}
            @if (session('error'))
                <x-alert type="error" :message="session('error')" />
            @endif

            @if (session('status') || session('success'))
                <x-alert type="success" :message="session('status') ?? session('success')" />
            @endif

            @php
                $user = Auth::user();
                $isSuperAdmin = $user->hasRole('super_admin');
                $isAdmin = $user->hasRole('admin');
                $isLector = $user->hasRole('lector');
                $roleName = $user->role?->name ?? 'Sin rol asignado';
                $roleShortName = $isSuperAdmin ? 'Director' : ($isAdmin ? 'Bibliotecario' : ($isLector ? 'Lector' : $roleName));

                $roleBadgeClasses = $isSuperAdmin
                    ? 'border-[#f59e0b] bg-[#fef3c7] text-[#78350f]'
                    : ($isAdmin
                        ? 'border-[#d1c9b8] bg-[#e3ded1] text-[#4a432e]'
                        : 'border-[#d1c9b8] bg-[#faf6ee] text-[#5c3e21]');

                if ($isSuperAdmin) {
                    $welcomeCopy = 'Como Director, cuenta con acceso completo a la administración del sistema, la gestión de usuarios y la configuración de roles y permisos.';
                } elseif ($isAdmin) {
                    $welcomeCopy = 'Como bibliotecario, puede gestionar el acervo, registrar la circulación y mantener actualizados los datos de los lectores.';
                } elseif ($isLector) {
                    $welcomeCopy = 'Como lector, puede consultar el directorio de autores, revisar los módulos habilitados para su cuenta y mantener sus datos personales al día.';
                } else {
                    $welcomeCopy = 'Consulte los módulos habilitados para su cuenta y mantenga sus datos personales al día.';
                }

                $icons = [
                    'users' => 'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z',
                    'book' => 'M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253',
                    'pen' => 'M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z',
                    'circulation' => 'M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4',
                    'warning' => 'M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z',
                    'shield' => 'M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z',
                    'user' => 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z',
                ];

                $modules = [];

                if ($user->hasPermission('books', 'read')) {
                    $modules[] = [
                        'url' => route('books.index'),
                        'title' => 'Acervo y catálogo',
                        'description' => 'Consulte el catálogo de libros y los datos editoriales del fondo bibliográfico.',
                        'action' => 'Explorar catálogo',
                        'icon' => $icons['book'],
                    ];
                }

                if ($user->hasPermission('authors', 'read')) {
                    $modules[] = [
                        'url' => route('authors.index'),
                        'title' => 'Autores',
                        'description' => 'Consulte y mantenga los registros de los autores vinculados al acervo.',
                        'action' => 'Ver autores',
                        'icon' => $icons['pen'],
                    ];
                }

                if ($user->hasPermission('transactions', 'read')) {
                    $modules[] = [
                        'url' => route('transactions.index'),
                        'title' => 'Circulación',
                        'description' => 'Registre préstamos, devoluciones y cancelaciones de la circulación.',
                        'action' => 'Abrir circulación',
                        'icon' => $icons['circulation'],
                    ];
                }

                if ($user->hasPermission('fines', 'read')) {
                    $modules[] = [
                        'url' => route('fines.index'),
                        'title' => 'Sanciones',
                        'description' => 'Consulte y gestione las sanciones asociadas a la circulación.',
                        'action' => 'Ver sanciones',
                        'icon' => $icons['warning'],
                    ];
                }

                if ($user->hasPermission('users', 'read')) {
                    if ($user->hasPermission('users', 'update')) {
                        $usersDescription = $isSuperAdmin
                            ? 'Administre cuentas, roles y datos de contacto del personal y los lectores.'
                            : 'Consulte y actualice los datos de contacto de lectores y personal.';
                        $usersAction = 'Gestionar usuarios';
                    } else {
                        $usersDescription = 'Consulte el directorio de lectores y personal de la biblioteca.';
                        $usersAction = 'Ver directorio';
                    }

                    $modules[] = [
                        'url' => route('users.index'),
                        'title' => 'Usuarios',
                        'description' => $usersDescription,
                        'action' => $usersAction,
                        'icon' => $icons['users'],
                    ];
                }

                if ($user->hasPermission('roles', 'read') || $user->hasPermission('permissions', 'read')) {
                    $canReadRoles = $user->hasPermission('roles', 'read');

                    $modules[] = [
                        'url' => $canReadRoles ? route('roles.index') : route('permissions.index'),
                        'title' => $canReadRoles ? 'Roles y permisos' : 'Permisos',
                        'description' => $canReadRoles
                            ? 'Revise los roles del sistema y su alcance de acceso.'
                            : 'Consulte los permisos disponibles y su alcance en el sistema.',
                        'action' => $canReadRoles ? 'Revisar accesos' : 'Ver permisos',
                        'icon' => $icons['shield'],
                    ];
                }

                $modules[] = [
                    'url' => route('profile.edit'),
                    'title' => 'Mi cuenta',
                    'description' => 'Actualice sus datos personales, su contraseña y sus preferencias de cuenta.',
                    'action' => 'Editar perfil',
                    'icon' => $icons['user'],
                ];

                $secondaryModules = [];

                foreach ([
                    ['module' => 'book_copies', 'title' => 'Ejemplares', 'route' => 'book-copies.index'],
                    ['module' => 'book_categories', 'title' => 'Categorías', 'route' => 'book-categories.index'],
                    ['module' => 'book_collections', 'title' => 'Colecciones', 'route' => 'book-collections.index'],
                    ['module' => 'locations', 'title' => 'Ubicaciones', 'route' => 'locations.index'],
                    ['module' => 'book_cases', 'title' => 'Estantes', 'route' => 'book-cases.index'],
                    ['module' => 'donors', 'title' => 'Donantes', 'route' => 'donors.index'],
                ] as $secondary) {
                    if ($user->hasPermission($secondary['module'], 'read')) {
                        $secondaryModules[] = [
                            'title' => $secondary['title'],
                            'url' => route($secondary['route']),
                        ];
                    }
                }

                if ($isSuperAdmin && $user->hasPermission('users', 'read')) {
                    $primaryAction = [
                        'url' => route('users.index'),
                        'label' => 'Gestionar usuarios',
                        'icon' => $icons['users'],
                    ];
                } elseif ($user->hasPermission('transactions', 'create')) {
                    $primaryAction = [
                        'url' => route('transactions.create'),
                        'label' => 'Registrar préstamo',
                        'icon' => $icons['circulation'],
                    ];
                } elseif ($user->hasPermission('books', 'read')) {
                    $primaryAction = [
                        'url' => route('books.index'),
                        'label' => 'Explorar catálogo',
                        'icon' => $icons['book'],
                    ];
                } elseif ($user->hasPermission('authors', 'read')) {
                    $primaryAction = [
                        'url' => route('authors.index'),
                        'label' => 'Explorar autores',
                        'icon' => $icons['pen'],
                    ];
                } elseif ($user->hasPermission('users', 'read')) {
                    $primaryAction = [
                        'url' => route('users.index'),
                        'label' => 'Consultar usuarios',
                        'icon' => $icons['users'],
                    ];
                } else {
                    $primaryAction = [
                        'url' => route('profile.edit'),
                        'label' => 'Mi perfil',
                        'icon' => $icons['user'],
                    ];
                }
            @endphp

            {{-- Bienvenida institucional --}}
            <section aria-labelledby="welcome-title" class="overflow-hidden rounded-2xl border border-[#e2dcce] bg-[#faf6ee] shadow-sm">
                <div class="grid gap-8 p-6 sm:p-8 xl:grid-cols-[minmax(0,1fr)_320px] xl:gap-10 xl:p-10">
                    <div class="flex flex-col justify-between gap-8">
                        <div>
                            <div class="flex flex-wrap items-center gap-x-4 gap-y-3">
                                <img src="{{ asset('images/LOGO-CASA-RAMOS-SUCRE.png') }}"
                                     alt="Logotipo de la Casa Ramos Sucre"
                                     width="1008"
                                     height="1041"
                                     decoding="async"
                                     class="h-14 w-auto sm:h-16">
                                <span class="hidden h-12 w-px bg-[#d1c9b8] sm:block" aria-hidden="true"></span>
                                <span class="min-w-0">
                                    <span class="block text-[11px] font-bold uppercase tracking-[0.18em] text-[#7c735a]">Biblioteca Literaria</span>
                                    <span class="block font-serif text-xl font-bold text-[#373222] sm:text-2xl">Casa Ramos Sucre</span>
                                </span>
                            </div>

                            <h1 id="welcome-title" class="mt-6 font-serif text-2xl font-bold leading-tight text-[#373222] sm:text-3xl xl:text-4xl">
                                Le damos la bienvenida, {{ $user->name }}
                            </h1>
                            <p class="mt-3 max-w-2xl text-sm leading-relaxed text-[#7c735a] sm:text-base">
                                {{ $welcomeCopy }}
                            </p>
                        </div>

                        <div class="space-y-4">
                            <div class="flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-center">
                                <a href="{{ $primaryAction['url'] }}"
                                   class="inline-flex items-center justify-center gap-2 rounded-md bg-[#4a432e] px-5 py-3 text-xs font-bold uppercase tracking-widest text-white shadow-sm transition-colors duration-150 hover:bg-[#373222] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#5c3e21] focus-visible:ring-offset-2 focus-visible:ring-offset-[#faf6ee] active:bg-[#2c281d]">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $primaryAction['icon'] }}" />
                                    </svg>
                                    {{ $primaryAction['label'] }}
                                </a>

                                @if ($primaryAction['url'] !== route('profile.edit'))
                                    <a href="{{ route('profile.edit') }}"
                                       class="inline-flex items-center justify-center rounded-md border border-[#d1c9b8] bg-[#faf6ee] px-5 py-3 text-xs font-bold uppercase tracking-widest text-[#5c3e21] transition-colors duration-150 hover:border-[#5c3e21] hover:bg-[#f3edd9] hover:text-[#373222] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#5c3e21] focus-visible:ring-offset-2 focus-visible:ring-offset-[#faf6ee]">
                                        Mi perfil
                                    </a>
                                @endif
                            </div>

                            <address class="not-italic flex flex-col gap-2 border-t border-[#e2dcce] pt-4 text-xs text-[#7c735a] sm:flex-row sm:flex-wrap sm:items-center sm:gap-x-5">
                                <span class="inline-flex items-start gap-2">
                                    <svg class="mt-0.5 h-4 w-4 shrink-0 text-[#5c3e21]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                    </svg>
                                    <span>Calle Sucre Nº 29, Cumaná — frente a la Iglesia Santa Inés</span>
                                </span>
                                <span class="inline-flex items-start gap-2">
                                    <svg class="mt-0.5 h-4 w-4 shrink-0 text-[#5c3e21]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5-9-5-9 5 9 5z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z" />
                                    </svg>
                                    <span>Vinculada a la Universidad de Oriente (UDO)</span>
                                </span>
                            </address>
                        </div>
                    </div>

                    {{-- Ficha de la cuenta --}}
                    <aside class="rounded-xl border border-[#d1c9b8] bg-[#f3edd9] p-5 sm:p-6">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <h2 class="font-serif text-lg font-bold text-[#373222]">Su cuenta</h2>
                            <span class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-[11px] font-bold uppercase tracking-wider {{ $roleBadgeClasses }}">
                                @if ($isSuperAdmin)
                                    <svg class="h-3 w-3" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.196-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118L2.98 10.1c-.783-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z" />
                                    </svg>
                                @endif
                                {{ $roleShortName }}
                            </span>
                        </div>

                        <dl class="mt-5 divide-y divide-[#d1c9b8] text-sm">
                            <div class="flex items-start justify-between gap-4 py-3 first:pt-0">
                                <dt class="text-[11px] font-bold uppercase tracking-wider text-[#7c735a]">Rol</dt>
                                <dd class="max-w-[65%] text-right font-medium text-[#373222]">{{ $roleName }}</dd>
                            </div>
                            <div class="flex items-start justify-between gap-4 py-3">
                                <dt class="text-[11px] font-bold uppercase tracking-wider text-[#7c735a]">Cédula</dt>
                                <dd class="max-w-[65%] text-right font-medium text-[#373222]">{{ $user->cedula ?: 'No registrada' }}</dd>
                            </div>
                            <div class="flex items-start justify-between gap-4 py-3">
                                <dt class="text-[11px] font-bold uppercase tracking-wider text-[#7c735a]">Correo</dt>
                                <dd class="max-w-[70%] break-all text-right font-medium text-[#373222]">{{ $user->email }}</dd>
                            </div>
                        </dl>

                        @if ($user->created_at)
                            <p class="mt-4 border-t border-[#d1c9b8] pt-4 text-[11px] text-[#7c735a]">
                                Cuenta creada el {{ $user->created_at->format('d/m/Y') }}
                            </p>
                        @endif
                    </aside>
                </div>
            </section>

            {{-- Accesos habilitados por permisos --}}
            <section aria-labelledby="modules-title" class="space-y-4">
                <div>
                    <h2 id="modules-title" class="font-serif text-xl font-bold text-[#373222] sm:text-2xl">Accesos del sistema</h2>
                    <p class="mt-1 text-sm text-[#7c735a]">Solo se muestran los módulos habilitados para su cuenta.</p>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach ($modules as $module)
                        <a href="{{ $module['url'] }}"
                           class="group flex flex-col justify-between rounded-xl border border-[#e2dcce] bg-[#faf6ee] p-5 shadow-sm transition duration-150 hover:border-[#d1c9b8] hover:bg-[#f3edd9] hover:shadow-md focus:outline-none focus-visible:ring-2 focus-visible:ring-[#5c3e21] focus-visible:ring-offset-2 focus-visible:ring-offset-[#f7f5f0]">
                            <div>
                                <span class="inline-flex h-10 w-10 items-center justify-center rounded-lg border border-[#e2dcce] bg-[#f3edd9] text-[#5c3e21] transition duration-150 group-hover:border-[#d1c9b8] group-hover:bg-[#faf6ee]">
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $module['icon'] }}" />
                                    </svg>
                                </span>
                                <h3 class="mt-4 font-serif text-lg font-bold text-[#373222]">{{ $module['title'] }}</h3>
                                <p class="mt-1.5 text-sm leading-relaxed text-[#7c735a]">{{ $module['description'] }}</p>
                            </div>
                            <span class="mt-5 inline-flex items-center gap-1.5 text-xs font-bold uppercase tracking-wider text-[#5c3e21]">
                                {{ $module['action'] }}
                                <svg class="h-3.5 w-3.5 transition-transform duration-150 group-hover:translate-x-1" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                                </svg>
                            </span>
                        </a>
                    @endforeach
                </div>

                @if (count($secondaryModules) > 0)
                    <div class="rounded-xl border border-dashed border-[#d1c9b8] bg-[#faf6ee] px-4 py-3 sm:px-5">
                        <div class="flex flex-col gap-2 sm:flex-row sm:flex-wrap sm:items-center sm:gap-x-4">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-[#7c735a]">Otros accesos</span>
                            @foreach ($secondaryModules as $secondaryModule)
                                <a href="{{ $secondaryModule['url'] }}"
                                   class="text-xs font-semibold text-[#5c3e21] hover:text-[#373222] hover:underline">
                                    {{ $secondaryModule['title'] }}
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif
            </section>

            {{-- Memoria institucional --}}
            <section aria-labelledby="heritage-title" class="overflow-hidden rounded-2xl border border-[#e2dcce] bg-[#f3edd9] shadow-sm">
                <div class="grid gap-6 p-6 sm:p-8 md:grid-cols-[190px_minmax(0,1fr)] md:items-center lg:grid-cols-[220px_minmax(0,1fr)] lg:gap-10">
                    <figure class="mx-auto w-full max-w-[220px] md:mx-0">
                        <div class="rounded-sm border border-[#d1c9b8] bg-[#faf6ee] p-2 shadow-sm">
                            <img src="{{ asset('images/Fotografia-Ramos-Sucre.jpg') }}"
                                 alt="Retrato de José Antonio Ramos Sucre"
                                 width="437"
                                 height="550"
                                 loading="lazy"
                                 decoding="async"
                                 class="h-auto w-full rounded-sm object-cover">
                        </div>
                        <figcaption class="mt-3 text-center text-[11px] leading-snug text-[#7c735a] md:text-left">
                            Retrato de José Antonio Ramos Sucre.
                        </figcaption>
                    </figure>

                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-[0.18em] text-[#7c735a]">Memoria y patrimonio</p>
                        <h2 id="heritage-title" class="mt-2 font-serif text-2xl font-bold text-[#373222]">La casa del poeta</h2>
                        <p class="mt-3 text-sm leading-relaxed text-[#373222]">
                            José Antonio Ramos Sucre (Cumaná, 1890 — Ginebra, 1930) fue poeta, ensayista y diplomático. Su obra, escrita en prosa poética, es una de las más singulares de la literatura venezolana del siglo XX.
                        </p>
                        <p class="mt-3 text-sm leading-relaxed text-[#7c735a]">
                            Su casa natal, en el casco histórico de Cumaná, es hoy la biblioteca literaria que lleva su nombre, vinculada a la Universidad de Oriente (UDO).
                        </p>
                        <p class="mt-5 border-t border-[#d1c9b8] pt-4 text-xs text-[#7c735a]">
                            Calle Sucre Nº 29, Cumaná — frente a la Iglesia Santa Inés.
                        </p>
                    </div>
                </div>
            </section>

        </div>
    </div>
</x-app-layout>
