<?php

use App\Http\Controllers\AuthorController;
use App\Http\Controllers\BookCategoryController;
use App\Http\Controllers\BookCollectionController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\UserController; // <--- 1. Agregado
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\App;

App::setLocale('es');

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

// <--- 2. Agregado: Rutas del CRUD para el Administrador
Route::middleware(['auth', 'admin'])->group(function () {
    Route::resource('users', UserController::class);

    // <--- 3. Agregado: Rutas del CRUD de Autores para el Administrador
    Route::resource('authors', AuthorController::class)->only([
        'index',
        'create',
        'store',
        'edit',
        'update',
        'destroy',
    ]);

    // <--- 4. Agregado: Rutas del CRUD de Colecciones Bibliográficas para el Administrador
    Route::resource('book-collections', BookCollectionController::class)->only([
        'index',
        'create',
        'store',
        'edit',
        'update',
        'destroy',
    ]);

    // <--- 5. Agregado: Rutas del CRUD de Ubicaciones para el Administrador
    Route::resource('locations', LocationController::class)->only([
        'index',
        'create',
        'store',
        'edit',
        'update',
        'destroy',
    ]);

    // <--- 6. Agregado: Rutas del CRUD de Categorías Bibliográficas para el Administrador
    Route::resource('book-categories', BookCategoryController::class)->only([
        'index',
        'create',
        'store',
        'edit',
        'update',
        'destroy',
    ]);
});

require __DIR__.'/auth.php';