<?php

use App\Http\Controllers\Catalog\AuthorController;
use App\Http\Controllers\Catalog\BookCategoryController;
use App\Http\Controllers\Catalog\BookCollectionController;
use App\Http\Controllers\Catalog\BookController;
use App\Http\Controllers\Circulation\FineController;
use App\Http\Controllers\Circulation\TransactionController;
use App\Http\Controllers\PhysicalInventory\BookCaseController;
use App\Http\Controllers\PhysicalInventory\BookCopyController;
use App\Http\Controllers\PhysicalInventory\DonorController;
use App\Http\Controllers\PhysicalInventory\LocationController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RoleController;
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
        ->middleware('check_permission:users,read')
        ->name('users.index');
    Route::get('users/create', [UserController::class, 'create'])
        ->middleware('check_permission:users,create')
        ->name('users.create');
    Route::post('users', [UserController::class, 'store'])
        ->middleware('check_permission:users,create')
        ->name('users.store');
    Route::get('users/{user}/edit', [UserController::class, 'edit'])
        ->middleware('check_permission:users,update')
        ->name('users.edit');
    Route::put('users/{user}', [UserController::class, 'update'])
        ->middleware('check_permission:users,update')
        ->name('users.update');
    Route::delete('users/{user}', [UserController::class, 'destroy'])
        ->middleware('check_permission:users,delete')
        ->name('users.destroy');

    // Authors
    Route::get('authors', [AuthorController::class, 'index'])
        ->middleware('check_permission:authors,read')
        ->name('authors.index');
    Route::get('authors/create', [AuthorController::class, 'create'])
        ->middleware('check_permission:authors,create')
        ->name('authors.create');
    Route::post('authors', [AuthorController::class, 'store'])
        ->middleware('check_permission:authors,create')
        ->name('authors.store');
    Route::get('authors/{author}', [AuthorController::class, 'show'])
        ->middleware('check_permission:authors,read')
        ->name('authors.show');
    Route::get('authors/{author}/edit', [AuthorController::class, 'edit'])
        ->middleware('check_permission:authors,update')
        ->name('authors.edit');
    Route::put('authors/{author}', [AuthorController::class, 'update'])
        ->middleware('check_permission:authors,update')
        ->name('authors.update');
    Route::delete('authors/{author}', [AuthorController::class, 'destroy'])
        ->middleware('check_permission:authors,delete')
        ->name('authors.destroy');

    // Books
    Route::get('books', [BookController::class, 'index'])
        ->middleware('check_permission:books,read')
        ->name('books.index');
    Route::get('books/create', [BookController::class, 'create'])
        ->middleware('check_permission:books,create')
        ->name('books.create');
    Route::post('books', [BookController::class, 'store'])
        ->middleware('check_permission:books,create')
        ->name('books.store');
    Route::get('books/{book}', [BookController::class, 'show'])
        ->middleware('check_permission:books,read')
        ->name('books.show');
    Route::get('books/{book}/edit', [BookController::class, 'edit'])
        ->middleware('check_permission:books,update')
        ->name('books.edit');
    Route::put('books/{book}', [BookController::class, 'update'])
        ->middleware('check_permission:books,update')
        ->name('books.update');
    Route::delete('books/{book}', [BookController::class, 'destroy'])
        ->middleware('check_permission:books,delete')
        ->name('books.destroy');

    // Transactions (circulación) - permisos granulares
    Route::get('transactions', [TransactionController::class, 'index'])
        ->middleware('check_permission:transactions,read')
        ->name('transactions.index');
    Route::get('transactions/create', [TransactionController::class, 'create'])
        ->middleware('check_permission:transactions,create')
        ->name('transactions.create');
    Route::post('transactions', [TransactionController::class, 'store'])
        ->middleware('check_permission:transactions,create')
        ->name('transactions.store');
    Route::patch('transactions/{transaction}/return', [TransactionController::class, 'processReturn'])
        ->middleware('check_permission:transactions,update')
        ->name('transactions.return');
    Route::patch('transactions/{transaction}/cancel', [TransactionController::class, 'cancel'])
        ->middleware('check_permission:transactions,update')
        ->name('transactions.cancel');
    Route::delete('transactions/{transaction}', [TransactionController::class, 'destroy'])
        ->middleware('check_permission:transactions,delete')
        ->name('transactions.destroy');
    Route::get('transactions/{transaction}', [TransactionController::class, 'show'])
        ->middleware('check_permission:transactions,read')
        ->name('transactions.show');

    // Fines (sanciones) - convención CRUD estándar
    Route::get('fines', [FineController::class, 'index'])
        ->middleware('check_permission:fines,read')
        ->name('fines.index');
    Route::get('fines/create', [FineController::class, 'create'])
        ->middleware('check_permission:fines,create')
        ->name('fines.create');
    Route::post('fines', [FineController::class, 'store'])
        ->middleware('check_permission:fines,create')
        ->name('fines.store');
    Route::get('fines/{fine}', [FineController::class, 'show'])
        ->middleware('check_permission:fines,read')
        ->name('fines.show');
    Route::get('fines/{fine}/edit', [FineController::class, 'edit'])
        ->middleware('check_permission:fines,update')
        ->name('fines.edit');
    Route::put('fines/{fine}', [FineController::class, 'update'])
        ->middleware('check_permission:fines,update')
        ->name('fines.update');
    Route::delete('fines/{fine}', [FineController::class, 'destroy'])
        ->middleware('check_permission:fines,delete')
        ->name('fines.destroy');
    Route::post('fines/{fine}/pay', [FineController::class, 'pay'])
        ->middleware('check_permission:fines,update')
        ->name('fines.pay');
    Route::post('fines/{fine}/waive', [FineController::class, 'waive'])
        ->middleware('check_permission:fines,update')
        ->name('fines.waive');

    // Roles
    Route::get('roles', [RoleController::class, 'index'])
        ->middleware('check_permission:roles,read')
        ->name('roles.index');
    Route::get('roles/create', [RoleController::class, 'create'])
        ->middleware('check_permission:roles,create')
        ->name('roles.create');
    Route::post('roles', [RoleController::class, 'store'])
        ->middleware('check_permission:roles,create')
        ->name('roles.store');
    Route::get('roles/{role}/edit', [RoleController::class, 'edit'])
        ->middleware('check_permission:roles,update')
        ->name('roles.edit');
    Route::put('roles/{role}', [RoleController::class, 'update'])
        ->middleware('check_permission:roles,update')
        ->name('roles.update');
    Route::delete('roles/{role}', [RoleController::class, 'destroy'])
        ->middleware('check_permission:roles,delete')
        ->name('roles.destroy');

    // Permissions
    Route::get('permissions', [PermissionController::class, 'index'])
        ->middleware('check_permission:permissions,read')
        ->name('permissions.index');
    Route::get('permissions/create', [PermissionController::class, 'create'])
        ->middleware('check_permission:permissions,create')
        ->name('permissions.create');
    Route::post('permissions', [PermissionController::class, 'store'])
        ->middleware('check_permission:permissions,create')
        ->name('permissions.store');
    Route::get('permissions/{permission}/edit', [PermissionController::class, 'edit'])
        ->middleware('check_permission:permissions,update')
        ->name('permissions.edit');
    Route::put('permissions/{permission}', [PermissionController::class, 'update'])
        ->middleware('check_permission:permissions,update')
        ->name('permissions.update');
    Route::delete('permissions/{permission}', [PermissionController::class, 'destroy'])
        ->middleware('check_permission:permissions,delete')
        ->name('permissions.destroy');

    // Book Collections - permisos granulares
    Route::get('book-collections', [BookCollectionController::class, 'index'])
        ->middleware('check_permission:book_collections,read')
        ->name('book-collections.index');
    Route::get('book-collections/create', [BookCollectionController::class, 'create'])
        ->middleware('check_permission:book_collections,create')
        ->name('book-collections.create');
    Route::post('book-collections', [BookCollectionController::class, 'store'])
        ->middleware('check_permission:book_collections,create')
        ->name('book-collections.store');
    Route::get('book-collections/{book_collection}', [BookCollectionController::class, 'show'])
        ->middleware('check_permission:book_collections,read')
        ->name('book-collections.show');
    Route::get('book-collections/{book_collection}/edit', [BookCollectionController::class, 'edit'])
        ->middleware('check_permission:book_collections,update')
        ->name('book-collections.edit');
    Route::put('book-collections/{book_collection}', [BookCollectionController::class, 'update'])
        ->middleware('check_permission:book_collections,update')
        ->name('book-collections.update');
    Route::delete('book-collections/{book_collection}', [BookCollectionController::class, 'destroy'])
        ->middleware('check_permission:book_collections,delete')
        ->name('book-collections.destroy');

    // Locations - permisos granulares
    Route::get('locations', [LocationController::class, 'index'])
        ->middleware('check_permission:locations,read')
        ->name('locations.index');
    Route::get('locations/create', [LocationController::class, 'create'])
        ->middleware('check_permission:locations,create')
        ->name('locations.create');
    Route::post('locations', [LocationController::class, 'store'])
        ->middleware('check_permission:locations,create')
        ->name('locations.store');
    Route::get('locations/{location}', [LocationController::class, 'show'])
        ->middleware('check_permission:locations,read')
        ->name('locations.show');
    Route::get('locations/{location}/edit', [LocationController::class, 'edit'])
        ->middleware('check_permission:locations,update')
        ->name('locations.edit');
    Route::put('locations/{location}', [LocationController::class, 'update'])
        ->middleware('check_permission:locations,update')
        ->name('locations.update');
    Route::delete('locations/{location}', [LocationController::class, 'destroy'])
        ->middleware('check_permission:locations,delete')
        ->name('locations.destroy');

    // Book Cases (inventario físico) - permisos granulares
    Route::get('book-cases', [BookCaseController::class, 'index'])
        ->middleware('check_permission:book_cases,read')
        ->name('book-cases.index');
    Route::get('book-cases/create', [BookCaseController::class, 'create'])
        ->middleware('check_permission:book_cases,create')
        ->name('book-cases.create');
    Route::post('book-cases', [BookCaseController::class, 'store'])
        ->middleware('check_permission:book_cases,create')
        ->name('book-cases.store');
    Route::get('book-cases/{book_case}', [BookCaseController::class, 'show'])
        ->middleware('check_permission:book_cases,read')
        ->name('book-cases.show');
    Route::get('book-cases/{book_case}/edit', [BookCaseController::class, 'edit'])
        ->middleware('check_permission:book_cases,update')
        ->name('book-cases.edit');
    Route::put('book-cases/{book_case}', [BookCaseController::class, 'update'])
        ->middleware('check_permission:book_cases,update')
        ->name('book-cases.update');
    Route::delete('book-cases/{book_case}', [BookCaseController::class, 'destroy'])
        ->middleware('check_permission:book_cases,delete')
        ->name('book-cases.destroy');

    // Donors (inventario físico) - permisos granulares
    Route::get('donors', [DonorController::class, 'index'])
        ->middleware('check_permission:donors,read')
        ->name('donors.index');
    Route::get('donors/create', [DonorController::class, 'create'])
        ->middleware('check_permission:donors,create')
        ->name('donors.create');
    Route::post('donors', [DonorController::class, 'store'])
        ->middleware('check_permission:donors,create')
        ->name('donors.store');
    Route::get('donors/{donor}', [DonorController::class, 'show'])
        ->middleware('check_permission:donors,read')
        ->name('donors.show');
    Route::get('donors/{donor}/edit', [DonorController::class, 'edit'])
        ->middleware('check_permission:donors,update')
        ->name('donors.edit');
    Route::put('donors/{donor}', [DonorController::class, 'update'])
        ->middleware('check_permission:donors,update')
        ->name('donors.update');
    Route::delete('donors/{donor}', [DonorController::class, 'destroy'])
        ->middleware('check_permission:donors,delete')
        ->name('donors.destroy');

    // Book Categories - permisos granulares
    Route::get('book-categories', [BookCategoryController::class, 'index'])
        ->middleware('check_permission:book_categories,read')
        ->name('book-categories.index');
    Route::get('book-categories/create', [BookCategoryController::class, 'create'])
        ->middleware('check_permission:book_categories,create')
        ->name('book-categories.create');
    Route::post('book-categories', [BookCategoryController::class, 'store'])
        ->middleware('check_permission:book_categories,create')
        ->name('book-categories.store');
    Route::get('book-categories/{book_category}', [BookCategoryController::class, 'show'])
        ->middleware('check_permission:book_categories,read')
        ->name('book-categories.show');
    Route::get('book-categories/{book_category}/edit', [BookCategoryController::class, 'edit'])
        ->middleware('check_permission:book_categories,update')
        ->name('book-categories.edit');
    Route::put('book-categories/{book_category}', [BookCategoryController::class, 'update'])
        ->middleware('check_permission:book_categories,update')
        ->name('book-categories.update');
    Route::delete('book-categories/{book_category}', [BookCategoryController::class, 'destroy'])
        ->middleware('check_permission:book_categories,delete')
        ->name('book-categories.destroy');

    // Book Copies - permisos granulares
    Route::get('book-copies', [BookCopyController::class, 'index'])
        ->middleware('check_permission:book_copies,read')
        ->name('book-copies.index');
    Route::get('book-copies/create', [BookCopyController::class, 'create'])
        ->middleware('check_permission:book_copies,create')
        ->name('book-copies.create');
    Route::post('book-copies', [BookCopyController::class, 'store'])
        ->middleware('check_permission:book_copies,create')
        ->name('book-copies.store');
    Route::get('book-copies/{book_copy}', [BookCopyController::class, 'show'])
        ->middleware('check_permission:book_copies,read')
        ->name('book-copies.show');
    Route::get('book-copies/{book_copy}/edit', [BookCopyController::class, 'edit'])
        ->middleware('check_permission:book_copies,update')
        ->name('book-copies.edit');
    Route::put('book-copies/{book_copy}', [BookCopyController::class, 'update'])
        ->middleware('check_permission:book_copies,update')
        ->name('book-copies.update');
    Route::delete('book-copies/{book_copy}', [BookCopyController::class, 'destroy'])
        ->middleware('check_permission:book_copies,delete')
        ->name('book-copies.destroy');
});

require __DIR__.'/auth.php';
