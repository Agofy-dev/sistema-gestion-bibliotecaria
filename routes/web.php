<?php

use App\Http\Controllers\Catalog\AuthorController;
use App\Http\Controllers\Catalog\BookCategoryController;
use App\Http\Controllers\Catalog\BookCollectionController;
use App\Http\Controllers\Catalog\BookController;
use App\Http\Controllers\Catalog\CatalogController;
use App\Http\Controllers\Circulation\InspectionController;
use App\Http\Controllers\Circulation\ReadingController;
use App\Http\Controllers\Donations\DonationController;
use App\Http\Controllers\PhysicalInventory\BookCopyController;
use App\Http\Controllers\PhysicalInventory\DonorController;
use App\Http\Controllers\PermisoController;
use App\Http\Controllers\PerfilController;
use App\Http\Controllers\Readers\MyStatusController;
use App\Http\Controllers\Readers\ReaderStatusController;
use App\Http\Controllers\Reports\HistoryController;
use App\Http\Controllers\Reports\ReportController;
use App\Http\Controllers\RolController;
use App\Http\Controllers\Sanctions\IncidentController;
use App\Http\Controllers\Sanctions\SanctionController;
use App\Http\Controllers\Sanctions\SanctionRuleController;
use App\Http\Controllers\UsuarioController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/inicio', function () {
    return view('inicio');
})->middleware(['auth', 'verified'])->name('inicio');

Route::middleware('auth')->group(function () {
    Route::get('/perfil', [PerfilController::class, 'editar'])->name('perfil.editar');
    Route::patch('/perfil', [PerfilController::class, 'actualizar'])->name('perfil.actualizar');
    Route::delete('/perfil', [PerfilController::class, 'eliminar'])->name('perfil.eliminar');
});

Route::middleware(['auth'])->group(function () {
    // Usuarios
    Route::get('usuarios', [UsuarioController::class, 'listar'])
        ->middleware('verificar_permiso:gestionar_usuarios')
        ->name('usuarios.listar');
    Route::get('usuarios/crear', [UsuarioController::class, 'crear'])
        ->middleware('verificar_permiso:gestionar_usuarios')
        ->name('usuarios.crear');
    Route::post('usuarios', [UsuarioController::class, 'guardar'])
        ->middleware('verificar_permiso:gestionar_usuarios')
        ->name('usuarios.guardar');
    Route::get('usuarios/{usuario}/editar', [UsuarioController::class, 'editar'])
        ->middleware('verificar_permiso:gestionar_usuarios')
        ->name('usuarios.editar');
    Route::put('usuarios/{usuario}', [UsuarioController::class, 'actualizar'])
        ->middleware('verificar_permiso:gestionar_usuarios')
        ->name('usuarios.actualizar');
    Route::delete('usuarios/{usuario}', [UsuarioController::class, 'eliminar'])
        ->middleware('verificar_permiso:gestionar_usuarios')
        ->name('usuarios.eliminar');

    // Authors
    Route::get('authors', [AuthorController::class, 'index'])
        ->middleware('verificar_permiso:gestionar_libros')
        ->name('authors.index');
    Route::get('authors/create', [AuthorController::class, 'create'])
        ->middleware('verificar_permiso:gestionar_libros')
        ->name('authors.create');
    Route::post('authors', [AuthorController::class, 'store'])
        ->middleware('verificar_permiso:gestionar_libros')
        ->name('authors.store');
    Route::get('authors/{author}', [AuthorController::class, 'show'])
        ->middleware('verificar_permiso:gestionar_libros')
        ->name('authors.show');
    Route::get('authors/{author}/edit', [AuthorController::class, 'edit'])
        ->middleware('verificar_permiso:gestionar_libros')
        ->name('authors.edit');
    Route::put('authors/{author}', [AuthorController::class, 'update'])
        ->middleware('verificar_permiso:gestionar_libros')
        ->name('authors.update');
    Route::delete('authors/{author}', [AuthorController::class, 'destroy'])
        ->middleware('verificar_permiso:gestionar_libros')
        ->name('authors.destroy');

    // Books
    Route::get('books', [BookController::class, 'index'])
        ->middleware('verificar_permiso:gestionar_libros')
        ->name('books.index');
    Route::get('books/create', [BookController::class, 'create'])
        ->middleware('verificar_permiso:gestionar_libros')
        ->name('books.create');
    Route::post('books', [BookController::class, 'store'])
        ->middleware('verificar_permiso:gestionar_libros')
        ->name('books.store');
    Route::get('books/{book}', [BookController::class, 'show'])
        ->middleware('verificar_permiso:gestionar_libros')
        ->name('books.show');
    Route::get('books/{book}/edit', [BookController::class, 'edit'])
        ->middleware('verificar_permiso:gestionar_libros')
        ->name('books.edit');
    Route::put('books/{book}', [BookController::class, 'update'])
        ->middleware('verificar_permiso:gestionar_libros')
        ->name('books.update');
    Route::delete('books/{book}', [BookController::class, 'destroy'])
        ->middleware('verificar_permiso:gestionar_libros')
        ->name('books.destroy');

    // Catálogo y disponibilidad para el Lector (CU-04/CU-05, RN-08)
    Route::get('catalog', [CatalogController::class, 'index'])
        ->middleware('verificar_permiso:consultar_catalogo')
        ->name('catalog.index');
    Route::get('catalog/{book}', [CatalogController::class, 'show'])
        ->middleware('verificar_permiso:consultar_catalogo')
        ->name('catalog.show');

    // Readings (lectura en sala) - permisos de un solo argumento
    Route::get('readings', [ReadingController::class, 'index'])
        ->middleware('verificar_permiso:gestionar_lecturas')
        ->name('readings.index');
    Route::get('readings/create', [ReadingController::class, 'create'])
        ->middleware('verificar_permiso:gestionar_lecturas')
        ->name('readings.create');
    Route::post('readings', [ReadingController::class, 'store'])
        ->middleware('verificar_permiso:gestionar_lecturas')
        ->name('readings.store');
    Route::get('readings/{reading}', [ReadingController::class, 'show'])
        ->middleware('verificar_permiso:gestionar_lecturas')
        ->name('readings.show');
    Route::patch('readings/{reading}/finalize', [ReadingController::class, 'finalize'])
        ->middleware('verificar_permiso:gestionar_devoluciones')
        ->name('readings.finalize');
    Route::patch('inspections/{inspection}/correct', [InspectionController::class, 'correct'])
        ->middleware('verificar_permiso:gestionar_devoluciones')
        ->name('inspections.correct');

    // Estado del lector (CU-07): cada Lector ve solo su propio estado.
    Route::get('my-status', [MyStatusController::class, 'show'])
        ->middleware('verificar_permiso:consultar_estado_propio')
        ->name('my-status');
    Route::get('readers/{user}/status', [ReaderStatusController::class, 'show'])
        ->middleware('verificar_permiso:gestionar_lecturas')
        ->name('readers.status');

    // Donations (CU-14) - registrar y decidir con permisos separados
    Route::get('donations', [DonationController::class, 'index'])
        ->middleware('verificar_permiso:registrar_donaciones')
        ->name('donations.index');
    Route::get('donations/create', [DonationController::class, 'create'])
        ->middleware('verificar_permiso:registrar_donaciones')
        ->name('donations.create');
    Route::post('donations', [DonationController::class, 'store'])
        ->middleware('verificar_permiso:registrar_donaciones')
        ->name('donations.store');
    Route::get('donations/{donation}', [DonationController::class, 'show'])
        ->middleware('verificar_permiso:registrar_donaciones')
        ->name('donations.show');
    Route::patch('donations/{donation}/decide', [DonationController::class, 'decide'])
        ->middleware('verificar_permiso:decidir_donaciones')
        ->name('donations.decide');

    // Incidencias y sanciones (RN-10, RN-11) - solo Director
    Route::get('incidents', [IncidentController::class, 'index'])
        ->middleware('verificar_permiso:gestionar_incidencias_sanciones')
        ->name('incidents.index');
    Route::get('incidents/create', [IncidentController::class, 'create'])
        ->middleware('verificar_permiso:gestionar_incidencias_sanciones')
        ->name('incidents.create');
    Route::post('incidents', [IncidentController::class, 'store'])
        ->middleware('verificar_permiso:gestionar_incidencias_sanciones')
        ->name('incidents.store');
    Route::get('incidents/{incident}', [IncidentController::class, 'show'])
        ->middleware('verificar_permiso:gestionar_incidencias_sanciones')
        ->name('incidents.show');
    Route::patch('incidents/{incident}/dismiss', [IncidentController::class, 'dismiss'])
        ->middleware('verificar_permiso:gestionar_incidencias_sanciones')
        ->name('incidents.dismiss');

    // Reglas de sanción (RF-21) - solo Director, sin borrado
    Route::get('sanction-rules', [SanctionRuleController::class, 'index'])
        ->middleware('verificar_permiso:administrar_reglas_sancion')
        ->name('sanction-rules.index');
    Route::get('sanction-rules/create', [SanctionRuleController::class, 'create'])
        ->middleware('verificar_permiso:administrar_reglas_sancion')
        ->name('sanction-rules.create');
    Route::post('sanction-rules', [SanctionRuleController::class, 'store'])
        ->middleware('verificar_permiso:administrar_reglas_sancion')
        ->name('sanction-rules.store');
    Route::get('sanction-rules/{sanctionRule}/edit', [SanctionRuleController::class, 'edit'])
        ->middleware('verificar_permiso:administrar_reglas_sancion')
        ->name('sanction-rules.edit');
    Route::put('sanction-rules/{sanctionRule}', [SanctionRuleController::class, 'update'])
        ->middleware('verificar_permiso:administrar_reglas_sancion')
        ->name('sanction-rules.update');

    // Sanciones aplicadas (RF-20) - solo Director
    Route::get('sanctions', [SanctionController::class, 'index'])
        ->middleware('verificar_permiso:gestionar_incidencias_sanciones')
        ->name('sanctions.index');
    Route::get('sanctions/{sanction}', [SanctionController::class, 'show'])
        ->middleware('verificar_permiso:gestionar_incidencias_sanciones')
        ->name('sanctions.show');
    Route::post('sanctions', [SanctionController::class, 'store'])
        ->middleware('verificar_permiso:gestionar_incidencias_sanciones')
        ->name('sanctions.store');
    Route::patch('sanctions/{sanction}/close', [SanctionController::class, 'close'])
        ->middleware('verificar_permiso:gestionar_incidencias_sanciones')
        ->name('sanctions.close');

    // Reportes (CU-18) - solo Director
    Route::get('reports', [ReportController::class, 'index'])
        ->middleware('verificar_permiso:gestionar_reportes')
        ->name('reports.index');
    Route::post('reports/export', [ReportController::class, 'export'])
        ->middleware('verificar_permiso:gestionar_reportes')
        ->name('reports.export');

    // Historial (CU-19) - solo Director
    Route::get('history', [HistoryController::class, 'index'])
        ->middleware('verificar_permiso:consultar_historial')
        ->name('history.index');
    Route::post('history/export', [HistoryController::class, 'export'])
        ->middleware('verificar_permiso:consultar_historial')
        ->name('history.export');

    // Roles (fijos: solo edición de descripción y permisos)
    Route::get('roles', [RolController::class, 'listar'])
        ->middleware('verificar_permiso:gestionar_roles_usuarios')
        ->name('roles.listar');
    Route::get('roles/{rol}/editar', [RolController::class, 'editar'])
        ->middleware('verificar_permiso:gestionar_permisos_roles')
        ->name('roles.editar');
    Route::put('roles/{rol}', [RolController::class, 'actualizar'])
        ->middleware('verificar_permiso:gestionar_permisos_roles')
        ->name('roles.actualizar');

    // Permisos (catálogo fijo, solo lectura)
    Route::get('permisos', [PermisoController::class, 'listar'])
        ->middleware('verificar_permiso:gestionar_permisos_roles')
        ->name('permisos.listar');

    // Book Collections - permisos granulares
    Route::get('book-collections', [BookCollectionController::class, 'index'])
        ->middleware('verificar_permiso:gestionar_categorias')
        ->name('book-collections.index');
    Route::get('book-collections/create', [BookCollectionController::class, 'create'])
        ->middleware('verificar_permiso:gestionar_categorias')
        ->name('book-collections.create');
    Route::post('book-collections', [BookCollectionController::class, 'store'])
        ->middleware('verificar_permiso:gestionar_categorias')
        ->name('book-collections.store');
    Route::get('book-collections/{book_collection}', [BookCollectionController::class, 'show'])
        ->middleware('verificar_permiso:gestionar_categorias')
        ->name('book-collections.show');
    Route::get('book-collections/{book_collection}/edit', [BookCollectionController::class, 'edit'])
        ->middleware('verificar_permiso:gestionar_categorias')
        ->name('book-collections.edit');
    Route::put('book-collections/{book_collection}', [BookCollectionController::class, 'update'])
        ->middleware('verificar_permiso:gestionar_categorias')
        ->name('book-collections.update');
    Route::delete('book-collections/{book_collection}', [BookCollectionController::class, 'destroy'])
        ->middleware('verificar_permiso:gestionar_categorias')
        ->name('book-collections.destroy');

    // Donors (inventario físico) - permisos granulares
    Route::get('donors', [DonorController::class, 'index'])
        ->middleware('verificar_permiso:registrar_donaciones')
        ->name('donors.index');
    Route::get('donors/create', [DonorController::class, 'create'])
        ->middleware('verificar_permiso:registrar_donaciones')
        ->name('donors.create');
    Route::post('donors', [DonorController::class, 'store'])
        ->middleware('verificar_permiso:registrar_donaciones')
        ->name('donors.store');
    Route::get('donors/{donor}', [DonorController::class, 'show'])
        ->middleware('verificar_permiso:registrar_donaciones')
        ->name('donors.show');
    Route::get('donors/{donor}/edit', [DonorController::class, 'edit'])
        ->middleware('verificar_permiso:registrar_donaciones')
        ->name('donors.edit');
    Route::put('donors/{donor}', [DonorController::class, 'update'])
        ->middleware('verificar_permiso:registrar_donaciones')
        ->name('donors.update');
    Route::delete('donors/{donor}', [DonorController::class, 'destroy'])
        ->middleware('verificar_permiso:registrar_donaciones')
        ->name('donors.destroy');

    // Book Categories - permisos granulares
    Route::get('book-categories', [BookCategoryController::class, 'index'])
        ->middleware('verificar_permiso:gestionar_categorias')
        ->name('book-categories.index');
    Route::get('book-categories/create', [BookCategoryController::class, 'create'])
        ->middleware('verificar_permiso:gestionar_categorias')
        ->name('book-categories.create');
    Route::post('book-categories', [BookCategoryController::class, 'store'])
        ->middleware('verificar_permiso:gestionar_categorias')
        ->name('book-categories.store');
    Route::get('book-categories/{book_category}', [BookCategoryController::class, 'show'])
        ->middleware('verificar_permiso:gestionar_categorias')
        ->name('book-categories.show');
    Route::get('book-categories/{book_category}/edit', [BookCategoryController::class, 'edit'])
        ->middleware('verificar_permiso:gestionar_categorias')
        ->name('book-categories.edit');
    Route::put('book-categories/{book_category}', [BookCategoryController::class, 'update'])
        ->middleware('verificar_permiso:gestionar_categorias')
        ->name('book-categories.update');
    Route::delete('book-categories/{book_category}', [BookCategoryController::class, 'destroy'])
        ->middleware('verificar_permiso:gestionar_categorias')
        ->name('book-categories.destroy');

    // Book Copies - permisos granulares
    Route::get('book-copies', [BookCopyController::class, 'index'])
        ->middleware('verificar_permiso:gestionar_ejemplares')
        ->name('book-copies.index');
    Route::get('book-copies/create', [BookCopyController::class, 'create'])
        ->middleware('verificar_permiso:gestionar_ejemplares')
        ->name('book-copies.create');
    Route::post('book-copies', [BookCopyController::class, 'store'])
        ->middleware('verificar_permiso:gestionar_ejemplares')
        ->name('book-copies.store');
    Route::get('book-copies/{book_copy}', [BookCopyController::class, 'show'])
        ->middleware('verificar_permiso:gestionar_ejemplares')
        ->name('book-copies.show');
    Route::get('book-copies/{book_copy}/edit', [BookCopyController::class, 'edit'])
        ->middleware('verificar_permiso:gestionar_ejemplares')
        ->name('book-copies.edit');
    Route::put('book-copies/{book_copy}', [BookCopyController::class, 'update'])
        ->middleware('verificar_permiso:gestionar_ejemplares')
        ->name('book-copies.update');
    Route::delete('book-copies/{book_copy}', [BookCopyController::class, 'destroy'])
        ->middleware('verificar_permiso:gestionar_ejemplares')
        ->name('book-copies.destroy');
});

require __DIR__.'/auth.php';
