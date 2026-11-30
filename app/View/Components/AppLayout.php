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

        'books.index' => 'Gestión de libros',
        'books.create' => 'Registrar un libro',
        'books.show' => 'Detalle del libro',
        'books.edit' => 'Editar libro',

        'authors.index' => 'Gestión de autores',
        'authors.create' => 'Registrar un autor',
        'authors.show' => 'Detalle del autor',
        'authors.edit' => 'Editar autor',

        'book-copies.index' => 'Gestión de Ejemplares',
        'book-copies.create' => 'Crear Nuevo Ejemplar',
        'book-copies.show' => 'Detalle del Ejemplar',
        'book-copies.edit' => 'Editar Ejemplar',

        'book-categories.index' => 'Gestión de Categorías',
        'book-categories.create' => 'Crear Nueva Categoría',
        'book-categories.show' => 'Detalle de la Categoría',
        'book-categories.edit' => 'Editar Categoría',

        'book-collections.index' => 'Gestión de Colecciones',
        'book-collections.create' => 'Crear Nueva Colección',
        'book-collections.show' => 'Detalle de la Colección',
        'book-collections.edit' => 'Editar Colección',

        'transactions.index' => 'Transacciones',
        'transactions.create' => 'Registrar Transacción',
        'transactions.show' => 'Detalle de la Transacción',

        'fines.index' => 'Sanciones',
        'fines.create' => 'Crear Nueva Sanción',
        'fines.show' => 'Detalle de la Sanción',
        'fines.edit' => 'Editar Sanción',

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

        'roles.index' => 'Gestión de Roles',
        'roles.create' => 'Crear Nuevo Rol',
        'roles.edit' => 'Editar Rol',

        'permissions.index' => 'Gestión de Permisos',
        'permissions.create' => 'Crear Nuevo Permiso',
        'permissions.edit' => 'Editar Permiso',

        'donors.index' => 'Gestión de Donantes',
        'donors.create' => 'Crear Nuevo Donante',
        'donors.show' => 'Detalle del Donante',
        'donors.edit' => 'Editar Donante',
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
     * Get the view / contents that represents the component.
     */
    public function render(): View
    {
        return view('layouts.app', ['pageTitle' => $this->pageTitle()]);
    }
}
