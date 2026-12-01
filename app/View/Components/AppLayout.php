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
        'inicio' => 'Panel de control',
        'perfil.editar' => 'Perfil',
        'mi-estado' => 'Mi estado',
        'lectores.estado' => 'Estado del lector',

        'catalogo.listar' => 'Catálogo',
        'catalogo.mostrar' => 'Ficha de la obra',

        'libros.listar' => 'Gestión de libros',
        'libros.crear' => 'Registrar un libro',
        'libros.mostrar' => 'Detalle del libro',
        'libros.editar' => 'Editar libro',

        'autores.listar' => 'Gestión de autores',
        'autores.crear' => 'Registrar un autor',
        'autores.mostrar' => 'Detalle del autor',
        'autores.editar' => 'Editar autor',

        'ejemplares.listar' => 'Gestión de Ejemplares',
        'ejemplares.crear' => 'Registrar ejemplar',
        'ejemplares.mostrar' => 'Detalle del Ejemplar',
        'ejemplares.editar' => 'Editar ejemplar',

        'categorias-libro.listar' => 'Gestión de Categorías',
        'categorias-libro.crear' => 'Crear Nueva Categoría',
        'categorias-libro.mostrar' => 'Detalle de la Categoría',
        'categorias-libro.editar' => 'Editar Categoría',

        'colecciones-libro.listar' => 'Gestión de Colecciones',
        'colecciones-libro.crear' => 'Crear Nueva Colección',
        'colecciones-libro.mostrar' => 'Detalle de la Colección',
        'colecciones-libro.editar' => 'Editar Colección',

        'lecturas.listar' => 'Lecturas en sala',
        'lecturas.crear' => 'Registrar lectura',
        'lecturas.mostrar' => 'Detalle de la lectura',

        'donaciones.listar' => 'Gestión de donaciones',
        'donaciones.crear' => 'Registrar donación',
        'donaciones.mostrar' => 'Detalle de la donación',

        'incidencias.listar' => 'Incidencias',
        'incidencias.crear' => 'Registrar incidencia',
        'incidencias.mostrar' => 'Detalle de la incidencia',

        'reglas-sancion.listar' => 'Reglas de sanción',
        'reglas-sancion.crear' => 'Registrar regla de sanción',
        'reglas-sancion.editar' => 'Editar regla de sanción',

        'sanciones.listar' => 'Sanciones',
        'sanciones.mostrar' => 'Detalle de la sanción',

        'reportes.listar' => 'Reportes',
        'historial.listar' => 'Historial',

        'usuarios.listar' => 'Gestión de Usuarios',
        'usuarios.crear' => 'Crear Nuevo Usuario',
        'usuarios.editar' => 'Editar Usuario',

        'roles.listar' => 'Roles del sistema',
        'roles.editar' => 'Editar Rol',

        'permisos.listar' => 'Catálogo de permisos',

        'donantes.listar' => 'Gestión de Donantes',
        'donantes.crear' => 'Crear Nuevo Donante',
        'donantes.mostrar' => 'Detalle del Donante',
        'donantes.editar' => 'Editar Donante',
    ];

    /**
     * Módulos agrupados por la sección visible en el sidebar.
     *
     * @var array<string, array{section: string, index: string, label: string}>
     */
    private const BREADCRUMB_MODULES = [
        'catalogo.' => ['section' => 'Acervo y catálogo', 'index' => 'catalogo.listar', 'label' => 'Catálogo'],
        'libros.' => ['section' => 'Acervo y catálogo', 'index' => 'libros.listar', 'label' => 'Libros'],
        'autores.' => ['section' => 'Acervo y catálogo', 'index' => 'autores.listar', 'label' => 'Autores'],
        'ejemplares.' => ['section' => 'Acervo y catálogo', 'index' => 'ejemplares.listar', 'label' => 'Ejemplares'],
        'categorias-libro.' => ['section' => 'Acervo y catálogo', 'index' => 'categorias-libro.listar', 'label' => 'Categorías'],
        'colecciones-libro.' => ['section' => 'Acervo y catálogo', 'index' => 'colecciones-libro.listar', 'label' => 'Colecciones'],
        'lecturas.' => ['section' => 'Circulación', 'index' => 'lecturas.listar', 'label' => 'Lecturas'],
        'donaciones.' => ['section' => 'Circulación', 'index' => 'donaciones.listar', 'label' => 'Donaciones'],
        'incidencias.' => ['section' => 'Circulación', 'index' => 'incidencias.listar', 'label' => 'Incidencias'],
        'reglas-sancion.' => ['section' => 'Circulación', 'index' => 'reglas-sancion.listar', 'label' => 'Reglas de sanción'],
        'sanciones.' => ['section' => 'Circulación', 'index' => 'sanciones.listar', 'label' => 'Sanciones'],
        'reportes.' => ['section' => 'Administración', 'index' => 'reportes.listar', 'label' => 'Reportes'],
        'historial.' => ['section' => 'Administración', 'index' => 'historial.listar', 'label' => 'Historial'],
        'usuarios.' => ['section' => 'Administración', 'index' => 'usuarios.listar', 'label' => 'Usuarios'],
        'roles.' => ['section' => 'Administración', 'index' => 'roles.listar', 'label' => 'Roles'],
        'permisos.' => ['section' => 'Administración', 'index' => 'permisos.listar', 'label' => 'Permisos'],
        'donantes.' => ['section' => 'Administración', 'index' => 'donantes.listar', 'label' => 'Donantes'],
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
            ['label' => 'Inicio', 'url' => $routeName === 'inicio' ? null : route('inicio')],
        ];

        if ($routeName === 'inicio') {
            return $trail;
        }

        if ($routeName === 'perfil.editar') {
            $trail[] = ['label' => 'Perfil', 'url' => null];

            return $trail;
        }

        if ($routeName === 'mi-estado') {
            $trail[] = ['label' => 'Mi estado', 'url' => null];

            return $trail;
        }

        if ($routeName === 'lectores.estado') {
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
