<?php

use App\Http\Controllers\Catalog\AuthorController;
use App\Http\Controllers\Catalog\BookCategoryController;
use App\Http\Controllers\Catalog\BookCollectionController;
use App\Http\Controllers\Catalog\BookController;
use App\Http\Controllers\Catalog\CatalogController;
use App\Http\Controllers\Circulation\InspectionController;
use App\Http\Controllers\Circulation\ReadingController;
use App\Http\Controllers\Donations\DonationController;
use App\Http\Controllers\PhysicalInventory\BookCaseController;
use App\Http\Controllers\PhysicalInventory\BookCopyController;
use App\Http\Controllers\PhysicalInventory\DonorController;
use App\Http\Controllers\PhysicalInventory\LocationController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Readers\MyStatusController;
use App\Http\Controllers\Readers\ReaderStatusController;
use App\Http\Controllers\Reports\HistoryController;
use App\Http\Controllers\Reports\ReportController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\Sanctions\IncidentController;
use App\Http\Controllers\Sanctions\SanctionController;
use App\Http\Controllers\Sanctions\SanctionRuleController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware(['auth'])->group(function () {
    // Users
    Route::get('users', [UserController::class, 'index'])
        ->middleware('check_permission:manage_users')
        ->name('users.index');
    Route::get('users/create', [UserController::class, 'create'])
        ->middleware('check_permission:manage_users')
        ->name('users.create');
    Route::post('users', [UserController::class, 'store'])
        ->middleware('check_permission:manage_users')
        ->name('users.store');
    Route::get('users/{user}/edit', [UserController::class, 'edit'])
        ->middleware('check_permission:manage_users')
        ->name('users.edit');
    Route::put('users/{user}', [UserController::class, 'update'])
        ->middleware('check_permission:manage_users')
        ->name('users.update');
    Route::delete('users/{user}', [UserController::class, 'destroy'])
        ->middleware('check_permission:manage_users')
        ->name('users.destroy');

    // Authors
    Route::get('authors', [AuthorController::class, 'index'])
        ->middleware('check_permission:manage_books')
        ->name('authors.index');
    Route::get('authors/create', [AuthorController::class, 'create'])
        ->middleware('check_permission:manage_books')
        ->name('authors.create');
    Route::post('authors', [AuthorController::class, 'store'])
        ->middleware('check_permission:manage_books')
        ->name('authors.store');
    Route::get('authors/{author}', [AuthorController::class, 'show'])
        ->middleware('check_permission:manage_books')
        ->name('authors.show');
    Route::get('authors/{author}/edit', [AuthorController::class, 'edit'])
        ->middleware('check_permission:manage_books')
        ->name('authors.edit');
    Route::put('authors/{author}', [AuthorController::class, 'update'])
        ->middleware('check_permission:manage_books')
        ->name('authors.update');
    Route::delete('authors/{author}', [AuthorController::class, 'destroy'])
        ->middleware('check_permission:manage_books')
        ->name('authors.destroy');

    // Books
    Route::get('books', [BookController::class, 'index'])
        ->middleware('check_permission:manage_books')
        ->name('books.index');
    Route::get('books/create', [BookController::class, 'create'])
        ->middleware('check_permission:manage_books')
        ->name('books.create');
    Route::post('books', [BookController::class, 'store'])
        ->middleware('check_permission:manage_books')
        ->name('books.store');
    Route::get('books/{book}', [BookController::class, 'show'])
        ->middleware('check_permission:manage_books')
        ->name('books.show');
    Route::get('books/{book}/edit', [BookController::class, 'edit'])
        ->middleware('check_permission:manage_books')
        ->name('books.edit');
    Route::put('books/{book}', [BookController::class, 'update'])
        ->middleware('check_permission:manage_books')
        ->name('books.update');
    Route::delete('books/{book}', [BookController::class, 'destroy'])
        ->middleware('check_permission:manage_books')
        ->name('books.destroy');

    // Catálogo y disponibilidad para el Lector (CU-04/CU-05, RN-08)
    Route::get('catalog', [CatalogController::class, 'index'])
        ->middleware('check_permission:consult_catalog')
        ->name('catalog.index');
    Route::get('catalog/{book}', [CatalogController::class, 'show'])
        ->middleware('check_permission:consult_catalog')
        ->name('catalog.show');

    // Readings (lectura en sala) - permisos de un solo argumento
    Route::get('readings', [ReadingController::class, 'index'])
        ->middleware('check_permission:manage_readings')
        ->name('readings.index');
    Route::get('readings/create', [ReadingController::class, 'create'])
        ->middleware('check_permission:manage_readings')
        ->name('readings.create');
    Route::post('readings', [ReadingController::class, 'store'])
        ->middleware('check_permission:manage_readings')
        ->name('readings.store');
    Route::get('readings/{reading}', [ReadingController::class, 'show'])
        ->middleware('check_permission:manage_readings')
        ->name('readings.show');
    Route::patch('readings/{reading}/finalize', [ReadingController::class, 'finalize'])
        ->middleware('check_permission:manage_returns')
        ->name('readings.finalize');
    Route::patch('inspections/{inspection}/correct', [InspectionController::class, 'correct'])
        ->middleware('check_permission:manage_returns')
        ->name('inspections.correct');

    // Estado del lector (CU-07): cada Lector ve solo su propio estado.
    Route::get('my-status', [MyStatusController::class, 'show'])
        ->middleware('check_permission:consult_own_status')
        ->name('my-status');
    Route::get('readers/{user}/status', [ReaderStatusController::class, 'show'])
        ->middleware('check_permission:manage_readings')
        ->name('readers.status');

    // Donations (CU-14) - registrar y decidir con permisos separados
    Route::get('donations', [DonationController::class, 'index'])
        ->middleware('check_permission:register_donations')
        ->name('donations.index');
    Route::get('donations/create', [DonationController::class, 'create'])
        ->middleware('check_permission:register_donations')
        ->name('donations.create');
    Route::post('donations', [DonationController::class, 'store'])
        ->middleware('check_permission:register_donations')
        ->name('donations.store');
    Route::get('donations/{donation}', [DonationController::class, 'show'])
        ->middleware('check_permission:register_donations')
        ->name('donations.show');
    Route::patch('donations/{donation}/decide', [DonationController::class, 'decide'])
        ->middleware('check_permission:decide_donations')
        ->name('donations.decide');

    // Incidencias y sanciones (RN-10, RN-11) - solo Director
    Route::get('incidents', [IncidentController::class, 'index'])
        ->middleware('check_permission:manage_incidents_sanctions')
        ->name('incidents.index');
    Route::get('incidents/create', [IncidentController::class, 'create'])
        ->middleware('check_permission:manage_incidents_sanctions')
        ->name('incidents.create');
    Route::post('incidents', [IncidentController::class, 'store'])
        ->middleware('check_permission:manage_incidents_sanctions')
        ->name('incidents.store');
    Route::get('incidents/{incident}', [IncidentController::class, 'show'])
        ->middleware('check_permission:manage_incidents_sanctions')
        ->name('incidents.show');
    Route::patch('incidents/{incident}/dismiss', [IncidentController::class, 'dismiss'])
        ->middleware('check_permission:manage_incidents_sanctions')
        ->name('incidents.dismiss');

    // Reglas de sanción (RF-21) - solo Director, sin borrado
    Route::get('sanction-rules', [SanctionRuleController::class, 'index'])
        ->middleware('check_permission:manage_sanction_rules')
        ->name('sanction-rules.index');
    Route::get('sanction-rules/create', [SanctionRuleController::class, 'create'])
        ->middleware('check_permission:manage_sanction_rules')
        ->name('sanction-rules.create');
    Route::post('sanction-rules', [SanctionRuleController::class, 'store'])
        ->middleware('check_permission:manage_sanction_rules')
        ->name('sanction-rules.store');
    Route::get('sanction-rules/{sanctionRule}/edit', [SanctionRuleController::class, 'edit'])
        ->middleware('check_permission:manage_sanction_rules')
        ->name('sanction-rules.edit');
    Route::put('sanction-rules/{sanctionRule}', [SanctionRuleController::class, 'update'])
        ->middleware('check_permission:manage_sanction_rules')
        ->name('sanction-rules.update');

    // Sanciones aplicadas (RF-20) - solo Director
    Route::get('sanctions', [SanctionController::class, 'index'])
        ->middleware('check_permission:manage_incidents_sanctions')
        ->name('sanctions.index');
    Route::get('sanctions/{sanction}', [SanctionController::class, 'show'])
        ->middleware('check_permission:manage_incidents_sanctions')
        ->name('sanctions.show');
    Route::post('sanctions', [SanctionController::class, 'store'])
        ->middleware('check_permission:manage_incidents_sanctions')
        ->name('sanctions.store');
    Route::patch('sanctions/{sanction}/close', [SanctionController::class, 'close'])
        ->middleware('check_permission:manage_incidents_sanctions')
        ->name('sanctions.close');

    // Reportes (CU-18) - solo Director
    Route::get('reports', [ReportController::class, 'index'])
        ->middleware('check_permission:manage_reports')
        ->name('reports.index');
    Route::post('reports/export', [ReportController::class, 'export'])
        ->middleware('check_permission:manage_reports')
        ->name('reports.export');

    // Historial (CU-19) - solo Director
    Route::get('history', [HistoryController::class, 'index'])
        ->middleware('check_permission:consult_history')
        ->name('history.index');
    Route::post('history/export', [HistoryController::class, 'export'])
        ->middleware('check_permission:consult_history')
        ->name('history.export');

    // Roles (fijos: solo edición de descripción y permisos)
    Route::get('roles', [RoleController::class, 'index'])
        ->middleware('check_permission:manage_user_roles')
        ->name('roles.index');
    Route::get('roles/{role}/edit', [RoleController::class, 'edit'])
        ->middleware('check_permission:manage_role_permissions')
        ->name('roles.edit');
    Route::put('roles/{role}', [RoleController::class, 'update'])
        ->middleware('check_permission:manage_role_permissions')
        ->name('roles.update');

    // Permissions (catálogo fijo, solo lectura)
    Route::get('permissions', [PermissionController::class, 'index'])
        ->middleware('check_permission:manage_role_permissions')
        ->name('permissions.index');

    // Book Collections - permisos granulares
    Route::get('book-collections', [BookCollectionController::class, 'index'])
        ->middleware('check_permission:manage_categories')
        ->name('book-collections.index');
    Route::get('book-collections/create', [BookCollectionController::class, 'create'])
        ->middleware('check_permission:manage_categories')
        ->name('book-collections.create');
    Route::post('book-collections', [BookCollectionController::class, 'store'])
        ->middleware('check_permission:manage_categories')
        ->name('book-collections.store');
    Route::get('book-collections/{book_collection}', [BookCollectionController::class, 'show'])
        ->middleware('check_permission:manage_categories')
        ->name('book-collections.show');
    Route::get('book-collections/{book_collection}/edit', [BookCollectionController::class, 'edit'])
        ->middleware('check_permission:manage_categories')
        ->name('book-collections.edit');
    Route::put('book-collections/{book_collection}', [BookCollectionController::class, 'update'])
        ->middleware('check_permission:manage_categories')
        ->name('book-collections.update');
    Route::delete('book-collections/{book_collection}', [BookCollectionController::class, 'destroy'])
        ->middleware('check_permission:manage_categories')
        ->name('book-collections.destroy');

    // Locations - permisos granulares
    Route::get('locations', [LocationController::class, 'index'])
        ->middleware('check_permission:manage_book_copies')
        ->name('locations.index');
    Route::get('locations/create', [LocationController::class, 'create'])
        ->middleware('check_permission:manage_book_copies')
        ->name('locations.create');
    Route::post('locations', [LocationController::class, 'store'])
        ->middleware('check_permission:manage_book_copies')
        ->name('locations.store');
    Route::get('locations/{location}', [LocationController::class, 'show'])
        ->middleware('check_permission:manage_book_copies')
        ->name('locations.show');
    Route::get('locations/{location}/edit', [LocationController::class, 'edit'])
        ->middleware('check_permission:manage_book_copies')
        ->name('locations.edit');
    Route::put('locations/{location}', [LocationController::class, 'update'])
        ->middleware('check_permission:manage_book_copies')
        ->name('locations.update');
    Route::delete('locations/{location}', [LocationController::class, 'destroy'])
        ->middleware('check_permission:manage_book_copies')
        ->name('locations.destroy');

    // Book Cases (inventario físico) - permisos granulares
    Route::get('book-cases', [BookCaseController::class, 'index'])
        ->middleware('check_permission:manage_book_copies')
        ->name('book-cases.index');
    Route::get('book-cases/create', [BookCaseController::class, 'create'])
        ->middleware('check_permission:manage_book_copies')
        ->name('book-cases.create');
    Route::post('book-cases', [BookCaseController::class, 'store'])
        ->middleware('check_permission:manage_book_copies')
        ->name('book-cases.store');
    Route::get('book-cases/{book_case}', [BookCaseController::class, 'show'])
        ->middleware('check_permission:manage_book_copies')
        ->name('book-cases.show');
    Route::get('book-cases/{book_case}/edit', [BookCaseController::class, 'edit'])
        ->middleware('check_permission:manage_book_copies')
        ->name('book-cases.edit');
    Route::put('book-cases/{book_case}', [BookCaseController::class, 'update'])
        ->middleware('check_permission:manage_book_copies')
        ->name('book-cases.update');
    Route::delete('book-cases/{book_case}', [BookCaseController::class, 'destroy'])
        ->middleware('check_permission:manage_book_copies')
        ->name('book-cases.destroy');

    // Donors (inventario físico) - permisos granulares
    Route::get('donors', [DonorController::class, 'index'])
        ->middleware('check_permission:register_donations')
        ->name('donors.index');
    Route::get('donors/create', [DonorController::class, 'create'])
        ->middleware('check_permission:register_donations')
        ->name('donors.create');
    Route::post('donors', [DonorController::class, 'store'])
        ->middleware('check_permission:register_donations')
        ->name('donors.store');
    Route::get('donors/{donor}', [DonorController::class, 'show'])
        ->middleware('check_permission:register_donations')
        ->name('donors.show');
    Route::get('donors/{donor}/edit', [DonorController::class, 'edit'])
        ->middleware('check_permission:register_donations')
        ->name('donors.edit');
    Route::put('donors/{donor}', [DonorController::class, 'update'])
        ->middleware('check_permission:register_donations')
        ->name('donors.update');
    Route::delete('donors/{donor}', [DonorController::class, 'destroy'])
        ->middleware('check_permission:register_donations')
        ->name('donors.destroy');

    // Book Categories - permisos granulares
    Route::get('book-categories', [BookCategoryController::class, 'index'])
        ->middleware('check_permission:manage_categories')
        ->name('book-categories.index');
    Route::get('book-categories/create', [BookCategoryController::class, 'create'])
        ->middleware('check_permission:manage_categories')
        ->name('book-categories.create');
    Route::post('book-categories', [BookCategoryController::class, 'store'])
        ->middleware('check_permission:manage_categories')
        ->name('book-categories.store');
    Route::get('book-categories/{book_category}', [BookCategoryController::class, 'show'])
        ->middleware('check_permission:manage_categories')
        ->name('book-categories.show');
    Route::get('book-categories/{book_category}/edit', [BookCategoryController::class, 'edit'])
        ->middleware('check_permission:manage_categories')
        ->name('book-categories.edit');
    Route::put('book-categories/{book_category}', [BookCategoryController::class, 'update'])
        ->middleware('check_permission:manage_categories')
        ->name('book-categories.update');
    Route::delete('book-categories/{book_category}', [BookCategoryController::class, 'destroy'])
        ->middleware('check_permission:manage_categories')
        ->name('book-categories.destroy');

    // Book Copies - permisos granulares
    Route::get('book-copies', [BookCopyController::class, 'index'])
        ->middleware('check_permission:manage_book_copies')
        ->name('book-copies.index');
    Route::get('book-copies/create', [BookCopyController::class, 'create'])
        ->middleware('check_permission:manage_book_copies')
        ->name('book-copies.create');
    Route::post('book-copies', [BookCopyController::class, 'store'])
        ->middleware('check_permission:manage_book_copies')
        ->name('book-copies.store');
    Route::get('book-copies/{book_copy}', [BookCopyController::class, 'show'])
        ->middleware('check_permission:manage_book_copies')
        ->name('book-copies.show');
    Route::get('book-copies/{book_copy}/edit', [BookCopyController::class, 'edit'])
        ->middleware('check_permission:manage_book_copies')
        ->name('book-copies.edit');
    Route::put('book-copies/{book_copy}', [BookCopyController::class, 'update'])
        ->middleware('check_permission:manage_book_copies')
        ->name('book-copies.update');
    Route::delete('book-copies/{book_copy}', [BookCopyController::class, 'destroy'])
        ->middleware('check_permission:manage_book_copies')
        ->name('book-copies.destroy');
});

require __DIR__.'/auth.php';
