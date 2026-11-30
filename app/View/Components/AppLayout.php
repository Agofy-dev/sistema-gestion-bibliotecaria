<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

class AppLayout extends Component
{
    /**
     * Títulos de página por nombre de ruta.
     *
     * Se resuelven en un único punto para que ninguna vista tenga que declarar
     * su propio título: cada página hereda el nombre de su módulo y las rutas
     * no mapeadas caen en config('app.name'). Los textos coinciden con el
     * encabezado visible (`<x-page-header>`) para mantener el documento y el
     * `<h1>` alineados. Rutas de escritura (store/update/destroy/pay/…) no se
     * incluyen porque redirigen y nunca renderizan HTML.
     *
     * @var array<string, string>
     */
    private const PAGE_TITLES = [
        'dashboard' => 'Panel de control',
        'profile.edit' => 'Perfil',
        'my-status' => 'Mi estado',
        'readers.status' => 'Estado del lector',

        'catalog.index' => 'Catálogo',
        'catalog.show' => 'Ficha de la obra',

        'books.index' => 'Gestión de libros',
        'books.create' => 'Registrar un libro',
        'books.show' => 'Detalle del libro',
        'books.edit' => 'Editar libro',

        'authors.index' => 'Gestión de autores',
        'authors.create' => 'Registrar un autor',
        'authors.show' => 'Detalle del autor',
        'authors.edit' => 'Editar autor',

        'book-copies.index' => 'Gestión de Ejemplares',
        'book-copies.create' => 'Registrar ejemplar',
        'book-copies.show' => 'Detalle del Ejemplar',
        'book-copies.edit' => 'Editar ejemplar',

        'book-categories.index' => 'Gestión de Categorías',
        'book-categories.create' => 'Crear Nueva Categoría',
        'book-categories.show' => 'Detalle de la Categoría',
        'book-categories.edit' => 'Editar Categoría',

        'book-collections.index' => 'Gestión de Colecciones',
        'book-collections.create' => 'Crear Nueva Colección',
        'book-collections.show' => 'Detalle de la Colección',
        'book-collections.edit' => 'Editar Colección',

        'readings.index' => 'Lecturas en sala',
        'readings.create' => 'Registrar lectura',
        'readings.show' => 'Detalle de la lectura',

        'donations.index' => 'Gestión de donaciones',
        'donations.create' => 'Registrar donación',
        'donations.show' => 'Detalle de la donación',

        'incidents.index' => 'Incidencias',
        'incidents.create' => 'Registrar incidencia',
        'incidents.show' => 'Detalle de la incidencia',

        'sanction-rules.index' => 'Reglas de sanción',
        'sanction-rules.create' => 'Registrar regla de sanción',
        'sanction-rules.edit' => 'Editar regla de sanción',

        'sanctions.index' => 'Sanciones',
        'sanctions.show' => 'Detalle de la sanción',

        'reports.index' => 'Reportes',
        'history.index' => 'Historial',

        'locations.index' => 'Gestión de Ubicaciones',
        'locations.create' => 'Crear Nueva Ubicación',
        'locations.show' => 'Detalle de la Ubicación',
        'locations.edit' => 'Editar Ubicación',

        'book-cases.index' => 'Gestión de Estantes',
        'book-cases.create' => 'Crear Nuevo Estante',
        'book-cases.show' => 'Detalle del Estante',
        'book-cases.edit' => 'Editar Estante',

        'users.index' => 'Gestión de Usuarios',
        'users.create' => 'Crear Nuevo Usuario',
        'users.edit' => 'Editar Usuario',

        'roles.index' => 'Roles del sistema',
        'roles.create' => 'Crear Nuevo Rol',
        'roles.edit' => 'Editar Rol',

        'permissions.index' => 'Catálogo de permisos',
        'permissions.create' => 'Crear Nuevo Permiso',
        'permissions.edit' => 'Editar Permiso',

        'donors.index' => 'Gestión de Donantes',
        'donors.create' => 'Crear Nuevo Donante',
        'donors.show' => 'Detalle del Donante',
        'donors.edit' => 'Editar Donante',
    ];

    /**
     * Módulos agrupados por la sección visible en el sidebar.
     *
     * @var array<string, array{section: string, index: string, label: string}>
     */
    private const BREADCRUMB_MODULES = [
        'catalog.' => ['section' => 'Acervo y catálogo', 'index' => 'catalog.index', 'label' => 'Catálogo'],
        'books.' => ['section' => 'Acervo y catálogo', 'index' => 'books.index', 'label' => 'Libros'],
        'authors.' => ['section' => 'Acervo y catálogo', 'index' => 'authors.index', 'label' => 'Autores'],
        'book-copies.' => ['section' => 'Acervo y catálogo', 'index' => 'book-copies.index', 'label' => 'Ejemplares'],
        'book-categories.' => ['section' => 'Acervo y catálogo', 'index' => 'book-categories.index', 'label' => 'Categorías'],
        'book-collections.' => ['section' => 'Acervo y catálogo', 'index' => 'book-collections.index', 'label' => 'Colecciones'],
        'readings.' => ['section' => 'Circulación', 'index' => 'readings.index', 'label' => 'Lecturas'],
        'donations.' => ['section' => 'Circulación', 'index' => 'donations.index', 'label' => 'Donaciones'],
        'incidents.' => ['section' => 'Circulación', 'index' => 'incidents.index', 'label' => 'Incidencias'],
        'sanction-rules.' => ['section' => 'Circulación', 'index' => 'sanction-rules.index', 'label' => 'Reglas de sanción'],
        'sanctions.' => ['section' => 'Circulación', 'index' => 'sanctions.index', 'label' => 'Sanciones'],
        'reports.' => ['section' => 'Administración', 'index' => 'reports.index', 'label' => 'Reportes'],
        'history.' => ['section' => 'Administración', 'index' => 'history.index', 'label' => 'Historial'],
        'locations.' => ['section' => 'Infraestructura', 'index' => 'locations.index', 'label' => 'Ubicaciones'],
        'book-cases.' => ['section' => 'Infraestructura', 'index' => 'book-cases.index', 'label' => 'Estantes'],
        'users.' => ['section' => 'Administración', 'index' => 'users.index', 'label' => 'Usuarios'],
        'roles.' => ['section' => 'Administración', 'index' => 'roles.index', 'label' => 'Roles'],
        'permissions.' => ['section' => 'Administración', 'index' => 'permissions.index', 'label' => 'Permisos'],
        'donors.' => ['section' => 'Administración', 'index' => 'donors.index', 'label' => 'Donantes'],
    ];

    /**
     * Título explícito opcional; si se omite se resuelve por ruta.
     */
    public function __construct(public ?string $title = null)
    {
    }

    /**
     * Título completo del documento: "<página> · <nombre de la aplicación>".
     * Sin página conocida devuelve solo config('app.name').
     */
    public function pageTitle(): string
    {
        $routeName = request()->route()?->getName();

        $page = $this->title
            ?? ($routeName !== null ? (self::PAGE_TITLES[$routeName] ?? null) : null);

        $appName = (string) config('app.name');

        return $page ? $page.' · '.$appName : $appName;
    }

    /**
     * Miga de pan global del shell autenticado.
     *
     * @return array<int, array{label: string, url: string|null}>
     */
    public function breadcrumbs(): array
    {
        $routeName = request()->route()?->getName();
        $trail = [
            ['label' => 'Inicio', 'url' => $routeName === 'dashboard' ? null : route('dashboard')],
        ];

        if ($routeName === 'dashboard') {
            return $trail;
        }

        if ($routeName === 'profile.edit') {
            $trail[] = ['label' => 'Perfil', 'url' => null];

            return $trail;
        }

        if ($routeName === 'my-status') {
            $trail[] = ['label' => 'Mi estado', 'url' => null];

            return $trail;
        }

        if ($routeName === 'readers.status') {
            $trail[] = ['label' => 'Circulación', 'url' => null];
            $trail[] = ['label' => 'Estado del lector', 'url' => null];

            return $trail;
        }

        foreach (self::BREADCRUMB_MODULES as $prefix => $module) {
            if ($routeName === null || ! str_starts_with($routeName, $prefix)) {
                continue;
            }

            $trail[] = ['label' => $module['section'], 'url' => null];
            $isIndex = $routeName === $module['index'];
            $trail[] = [
                'label' => $module['label'],
                'url' => $isIndex ? null : route($module['index']),
            ];

            if (! $isIndex && isset(self::PAGE_TITLES[$routeName])) {
                $trail[] = ['label' => self::PAGE_TITLES[$routeName], 'url' => null];
            }

            return $trail;
        }

        return $trail;
    }

    /**
     * Get the view / contents that represents the component.
     */
    public function render(): View
    {
        return view('layouts.app', [
            'pageTitle' => $this->pageTitle(),
            'breadcrumbTrail' => $this->breadcrumbs(),
        ]);
    }
}
