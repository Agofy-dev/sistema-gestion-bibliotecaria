<x-app-layout>
    <div class="min-h-screen bg-paper py-8 sm:py-10">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">

            {{-- Alertas de sesión --}}
            @if (session('error'))
                <x-alerta type="error" :message="session('error')" />
            @endif

            @if (session('status') || session('success'))
                <x-alerta type="success" :message="session('status') ?? session('success')" />
            @endif

            @php
                $usuario = Auth::user();
                $esSuperAdmin = $usuario->tieneRol('super_admin');
                $esBibliotecario = $usuario->tieneRol('admin');
                $esLector = $usuario->tieneRol('lector');
                $nombreRol = $usuario->rol?->nombre ?? 'Sin rol asignado';
                $nombreRolCorto = $esSuperAdmin ? 'Director' : ($esBibliotecario ? 'Bibliotecario' : ($esLector ? 'Lector' : $nombreRol));

                $clasesInsigniaRol = $esSuperAdmin
                    ? 'border-warning-line bg-warning-soft text-warning'
                    : ($esBibliotecario
                        ? 'border-line-strong bg-surface-muted text-primary'
                        : 'border-line-strong bg-parchment text-coffee');

                if ($esSuperAdmin) {
                    $mensajeBienvenida = 'Como Director, cuenta con acceso completo a la administración del sistema, la gestión de usuarios y la configuración de roles y permisos.';
                } elseif ($esBibliotecario) {
                    $mensajeBienvenida = 'Como bibliotecario, puede gestionar el acervo, registrar la circulación y mantener actualizados los datos de los lectores.';
                } elseif ($esLector) {
                    $mensajeBienvenida = 'Como lector, puede consultar el directorio de autores, revisar los módulos habilitados para su cuenta y mantener sus datos personales al día.';
                } else {
                    $mensajeBienvenida = 'Consulte los módulos habilitados para su cuenta y mantenga sus datos personales al día.';
                }

                $iconos = [
                    'usuarios' => 'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z',
                    'libro' => 'M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253',
                    'pluma' => 'M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z',
                    'circulacion' => 'M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4',
                    'advertencia' => 'M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z',
                    'escudo' => 'M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z',
                    'usuario' => 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z',
                ];

                $modulos = [];

                if ($usuario->tienePermiso('gestionar_libros')) {
                    $modulos[] = [
                        'url' => route('libros.listar'),
                        'titulo' => 'Acervo y catálogo',
                        'descripcion' => 'Consulte el catálogo de libros y los datos editoriales del fondo bibliográfico.',
                        'accion' => 'Explorar catálogo',
                        'icono' => $iconos['libro'],
                    ];
                }

                if ($usuario->tienePermiso('gestionar_libros')) {
                    $modulos[] = [
                        'url' => route('autores.listar'),
                        'titulo' => 'Autores',
                        'descripcion' => 'Consulte y mantenga los registros de los autores vinculados al acervo.',
                        'accion' => 'Ver autores',
                        'icono' => $iconos['pluma'],
                    ];
                }

                if ($usuario->tienePermiso('gestionar_lecturas')) {
                    $modulos[] = [
                        'url' => route('lecturas.listar'),
                        'titulo' => 'Lecturas en sala',
                        'descripcion' => 'Registre lecturas en sala, finalícelas con su inspección física y consulte el historial.',
                        'accion' => 'Abrir lecturas',
                        'icono' => $iconos['circulacion'],
                    ];
                }

                if ($usuario->tienePermiso('gestionar_incidencias_sanciones')) {
                    $modulos[] = [
                        'url' => route('sanciones.listar'),
                        'titulo' => 'Sanciones',
                        'descripcion' => 'Consulte las incidencias y las sanciones disciplinarias aplicadas por la Dirección.',
                        'accion' => 'Ver sanciones',
                        'icono' => $iconos['advertencia'],
                    ];
                }

                if ($usuario->tienePermiso('gestionar_usuarios')) {
                    if ($usuario->tienePermiso('gestionar_usuarios')) {
                        $descripcionUsuarios = $esSuperAdmin
                            ? 'Administre cuentas, roles y datos de contacto del personal y los lectores.'
                            : 'Consulte y actualice los datos de contacto de lectores y personal.';
                        $accionUsuarios = 'Gestionar usuarios';
                    } else {
                        $descripcionUsuarios = 'Consulte el directorio de lectores y personal de la biblioteca.';
                        $accionUsuarios = 'Ver directorio';
                    }

                    $modulos[] = [
                        'url' => route('usuarios.listar'),
                        'titulo' => 'Usuarios',
                        'descripcion' => $descripcionUsuarios,
                        'accion' => $accionUsuarios,
                        'icono' => $iconos['usuarios'],
                    ];
                }

                if ($usuario->tienePermiso('gestionar_roles_usuarios') || $usuario->tienePermiso('gestionar_permisos_roles')) {
                    $puedeLeerRoles = $usuario->tienePermiso('gestionar_roles_usuarios');

                    $modulos[] = [
                        'url' => $puedeLeerRoles ? route('roles.listar') : route('permisos.listar'),
                        'titulo' => $puedeLeerRoles ? 'Roles y permisos' : 'Permisos',
                        'descripcion' => $puedeLeerRoles
                            ? 'Revise los roles del sistema y su alcance de acceso.'
                            : 'Consulte los permisos disponibles y su alcance en el sistema.',
                        'accion' => $puedeLeerRoles ? 'Revisar accesos' : 'Ver permisos',
                        'icono' => $iconos['escudo'],
                    ];
                }

                $modulos[] = [
                    'url' => route('perfil.editar'),
                    'titulo' => 'Mi cuenta',
                    'descripcion' => 'Actualice sus datos personales y su contraseña.',
                    'accion' => 'Editar perfil',
                    'icono' => $iconos['usuario'],
                ];

                $modulosSecundarios = [];

                foreach ([
                    ['permiso' => 'gestionar_ejemplares', 'titulo' => 'Ejemplares', 'ruta' => 'ejemplares.listar'],
                    ['permiso' => 'gestionar_categorias', 'titulo' => 'Categorías', 'ruta' => 'categorias-libro.listar'],
                    ['permiso' => 'gestionar_categorias', 'titulo' => 'Colecciones', 'ruta' => 'colecciones-libro.listar'],
                    ['permiso' => 'registrar_donaciones', 'titulo' => 'Donantes', 'ruta' => 'donantes.listar'],
                ] as $secundario) {
                    if ($usuario->tienePermiso($secundario['permiso'])) {
                        $modulosSecundarios[] = [
                            'titulo' => $secundario['titulo'],
                            'url' => route($secundario['ruta']),
                        ];
                    }
                }

                if ($esSuperAdmin && $usuario->tienePermiso('gestionar_usuarios')) {
                    $accionPrincipal = [
                        'url' => route('usuarios.listar'),
                        'etiqueta' => 'Gestionar usuarios',
                        'icono' => $iconos['usuarios'],
                    ];
                } elseif ($usuario->tienePermiso('gestionar_lecturas')) {
                    $accionPrincipal = [
                        'url' => route('lecturas.crear'),
                        'etiqueta' => 'Registrar lectura',
                        'icono' => $iconos['circulacion'],
                    ];
                } elseif ($usuario->tienePermiso('gestionar_libros')) {
                    $accionPrincipal = [
                        'url' => route('libros.listar'),
                        'etiqueta' => 'Explorar catálogo',
                        'icono' => $iconos['libro'],
                    ];
                } elseif ($usuario->tienePermiso('gestionar_libros')) {
                    $accionPrincipal = [
                        'url' => route('autores.listar'),
                        'etiqueta' => 'Explorar autores',
                        'icono' => $iconos['pluma'],
                    ];
                } elseif ($usuario->tienePermiso('gestionar_usuarios')) {
                    $accionPrincipal = [
                        'url' => route('usuarios.listar'),
                        'etiqueta' => 'Consultar usuarios',
                        'icono' => $iconos['usuarios'],
                    ];
                } else {
                    $accionPrincipal = [
                        'url' => route('perfil.editar'),
                        'etiqueta' => 'Mi perfil',
                        'icono' => $iconos['usuario'],
                    ];
                }
            @endphp

            {{-- Bienvenida institucional --}}
            <section aria-labelledby="welcome-title" class="overflow-hidden rounded-2xl border border-line bg-parchment shadow-sm">
                <div class="grid gap-8 p-6 sm:p-8 xl:grid-cols-[minmax(0,1fr)_320px] xl:gap-10 xl:p-10">
                    <div class="flex flex-col justify-between gap-8">
                        <div>
                            <div class="flex flex-wrap items-center gap-x-4 gap-y-3">
                                <img src="{{ asset('images/optimized/logo-casa-ramos-sucre.webp') }}"
                                     alt="Logotipo de la Casa Ramos Sucre"
                                     width="256"
                                     height="264"
                                     decoding="async"
                                     class="h-14 w-14 rounded-full border border-line-strong object-cover sm:h-16 sm:w-16">
                                <span class="hidden h-12 w-px bg-line-strong sm:block" aria-hidden="true"></span>
                                <span class="min-w-0">
                                    <span class="block text-[11px] font-bold uppercase tracking-[0.18em] text-muted">Biblioteca Literaria</span>
                                    <span class="block font-serif text-xl font-bold text-ink sm:text-2xl">Casa Ramos Sucre</span>
                                </span>
                            </div>

                            <h1 id="welcome-title" class="mt-6 font-serif text-2xl font-bold leading-tight text-ink sm:text-3xl xl:text-4xl">
                                Le damos la bienvenida, {{ $usuario->primer_nombre }}
                            </h1>
                            <p class="mt-3 max-w-2xl text-sm leading-relaxed text-muted sm:text-base">
                                {{ $mensajeBienvenida }}
                            </p>
                        </div>

                        <div class="space-y-4">
                            <div class="flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-center">
                                <a href="{{ $accionPrincipal['url'] }}"
                                   class="inline-flex items-center justify-center gap-2 rounded-md bg-primary px-5 py-3 text-xs font-bold uppercase tracking-widest text-parchment shadow-sm transition-colors duration-150 hover:bg-primary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-parchment active:bg-primary-active">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $accionPrincipal['icono'] }}" />
                                    </svg>
                                    {{ $accionPrincipal['etiqueta'] }}
                                </a>

                                @if ($accionPrincipal['url'] !== route('perfil.editar'))
                                    <a href="{{ route('perfil.editar') }}"
                                       class="inline-flex items-center justify-center rounded-md border border-line-strong bg-parchment px-5 py-3 text-xs font-bold uppercase tracking-widest text-coffee transition-colors duration-150 hover:border-coffee hover:bg-surface-muted hover:text-ink focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-parchment">
                                        Mi perfil
                                    </a>
                                @endif
                            </div>

                            <address class="not-italic flex flex-col gap-2 border-t border-line pt-4 text-xs text-muted sm:flex-row sm:flex-wrap sm:items-center sm:gap-x-5">
                                <span class="inline-flex items-start gap-2">
                                    <svg class="mt-0.5 h-4 w-4 shrink-0 text-coffee" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                    </svg>
                                    <span>Calle Sucre Nº 29, Cumaná — frente a la Iglesia Santa Inés</span>
                                </span>
                                <span class="inline-flex items-start gap-2">
                                    <svg class="mt-0.5 h-4 w-4 shrink-0 text-coffee" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5-9-5-9 5 9 5z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z" />
                                    </svg>
                                    <span>Vinculada a la Universidad de Oriente (UDO)</span>
                                </span>
                            </address>
                        </div>
                    </div>

                    {{-- Ficha de la cuenta --}}
                    <aside class="rounded-xl border border-line-strong bg-stone-soft p-5 sm:p-6">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <h2 class="font-serif text-lg font-bold text-ink">Su cuenta</h2>
                            <span class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-[11px] font-bold uppercase tracking-wider {{ $clasesInsigniaRol }}">
                                @if ($esSuperAdmin)
                                    <svg class="h-3 w-3" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.196-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118L2.98 10.1c-.783-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z" />
                                    </svg>
                                @endif
                                {{ $nombreRolCorto }}
                            </span>
                        </div>

                        <dl class="mt-5 divide-y divide-line-strong text-sm">
                            <div class="flex items-start justify-between gap-4 py-3 first:pt-0">
                                <dt class="text-[11px] font-bold uppercase tracking-wider text-muted">Rol</dt>
                                <dd class="max-w-[65%] text-right font-medium text-ink">{{ $nombreRol }}</dd>
                            </div>
                            <div class="flex items-start justify-between gap-4 py-3">
                                <dt class="text-[11px] font-bold uppercase tracking-wider text-muted">Cédula</dt>
                                <dd class="max-w-[65%] text-right font-medium text-ink">{{ $usuario->cedula ?: 'No registrada' }}</dd>
                            </div>
                            <div class="flex items-start justify-between gap-4 py-3">
                                <dt class="text-[11px] font-bold uppercase tracking-wider text-muted">Correo</dt>
                                <dd class="max-w-[70%] break-all text-right font-medium text-ink">{{ $usuario->email }}</dd>
                            </div>
                        </dl>

                        @if ($usuario->created_at)
                            <p class="mt-4 border-t border-line-strong pt-4 text-[11px] text-muted">
                                Cuenta creada el {{ $usuario->created_at->format('d/m/Y') }}
                            </p>
                        @endif
                    </aside>
                </div>
            </section>

            {{-- Accesos habilitados por permisos --}}
            <section aria-labelledby="modules-title" class="space-y-4">
                <div>
                    <h2 id="modules-title" class="font-serif text-xl font-bold text-ink sm:text-2xl">Accesos del sistema</h2>
                    <p class="mt-1 text-sm text-muted">Solo se muestran los módulos habilitados para su cuenta.</p>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach ($modulos as $modulo)
                        <a href="{{ $modulo['url'] }}"
                           class="group flex flex-col justify-between rounded-xl border border-line bg-parchment p-5 shadow-sm transition duration-150 hover:border-line-strong hover:bg-surface-muted hover:shadow-md focus:outline-none focus-visible:ring-2 focus-visible:ring-coffee focus-visible:ring-offset-2 focus-visible:ring-offset-paper">
                            <div>
                                <span class="inline-flex h-10 w-10 items-center justify-center rounded-lg border border-line bg-surface-muted text-coffee transition duration-150 group-hover:border-line-strong group-hover:bg-parchment">
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $modulo['icono'] }}" />
                                    </svg>
                                </span>
                                <h3 class="mt-4 font-serif text-lg font-bold text-ink">{{ $modulo['titulo'] }}</h3>
                                <p class="mt-1.5 text-sm leading-relaxed text-muted">{{ $modulo['descripcion'] }}</p>
                            </div>
                            <span class="mt-5 inline-flex items-center gap-1.5 text-xs font-bold uppercase tracking-wider text-coffee">
                                {{ $modulo['accion'] }}
                                <svg class="h-3.5 w-3.5 transition-transform duration-150 group-hover:translate-x-1" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                                </svg>
                            </span>
                        </a>
                    @endforeach
                </div>

                @if (count($modulosSecundarios) > 0)
                    <div class="rounded-xl border border-dashed border-line-strong bg-parchment px-4 py-3 sm:px-5">
                        <div class="flex flex-col gap-2 sm:flex-row sm:flex-wrap sm:items-center sm:gap-x-4">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-muted">Otros accesos</span>
                            @foreach ($modulosSecundarios as $moduloSecundario)
                                <a href="{{ $moduloSecundario['url'] }}"
                                   class="text-xs font-semibold text-coffee hover:text-ink hover:underline">
                                    {{ $moduloSecundario['titulo'] }}
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif
            </section>

            {{-- Memoria institucional --}}
            <section aria-labelledby="heritage-title" class="overflow-hidden rounded-2xl border border-line bg-surface-muted shadow-sm">
                <div class="grid gap-6 p-6 sm:p-8 md:grid-cols-[190px_minmax(0,1fr)] md:items-center lg:grid-cols-[220px_minmax(0,1fr)] lg:gap-10">
                    <figure class="mx-auto w-full max-w-[220px] md:mx-0">
                        <div class="rounded-sm border border-line-strong bg-parchment p-2 shadow-sm">
                            <img src="{{ asset('images/optimized/retrato-ramos-sucre.webp') }}"
                                 alt="Retrato de José Antonio Ramos Sucre"
                                 width="400"
                                 height="504"
                                 loading="lazy"
                                 decoding="async"
                                 class="h-auto w-full rounded-sm object-cover">
                        </div>
                        <figcaption class="mt-3 text-center text-[11px] leading-snug text-muted md:text-left">
                            Retrato de José Antonio Ramos Sucre.
                        </figcaption>
                    </figure>

                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-[0.18em] text-muted">Memoria y patrimonio</p>
                        <h2 id="heritage-title" class="mt-2 font-serif text-2xl font-bold text-ink">La casa del poeta</h2>
                        <p class="mt-3 text-sm leading-relaxed text-ink">
                            José Antonio Ramos Sucre (Cumaná, 1890 — Ginebra, 1930) fue poeta, ensayista y diplomático. Su obra, escrita en prosa poética, es una de las más singulares de la literatura venezolana del siglo XX.
                        </p>
                        <p class="mt-3 text-sm leading-relaxed text-muted">
                            Su casa natal, en el casco histórico de Cumaná, es hoy la biblioteca literaria que lleva su nombre, vinculada a la Universidad de Oriente (UDO).
                        </p>
                        <p class="mt-5 border-t border-line-strong pt-4 text-xs text-muted">
                            Calle Sucre Nº 29, Cumaná — frente a la Iglesia Santa Inés.
                        </p>
                    </div>
                </div>
            </section>

        </div>
    </div>
</x-app-layout>
