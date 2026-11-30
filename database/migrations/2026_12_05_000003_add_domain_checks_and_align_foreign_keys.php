<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * F7-T3 · Cierra los dominios y las acciones referenciales del diccionario.
 *
 * F3–F5 ya crearon 8 de los 11 `CHECK` (donaciones, inspecciones, incidencias,
 * reglas y sanciones). Esta migración agrega los 3 restantes:
 * `roles.name`, `users.status` y `book_copies.operational_status`.
 *
 * Además alinea las FK con el diccionario §9:
 * - `book_copies.book_id`: CASCADE → RESTRICT (no borrar una obra con
 *   ejemplares).
 * - `users.role_id`: NO ACTION → RESTRICT explícito.
 * - `donations.donor_id`: NO ACTION → RESTRICT explícito.
 *
 * SQLite no permite alterar FK existentes ni agrega `CHECK` con la misma
 * semántica de PostgreSQL; en ese motor los dominios se validan con Form
 * Requests y tests de aplicación (ver `tests/Feature/Schema`).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement(
            "ALTER TABLE roles ADD CONSTRAINT roles_name_check CHECK (name IN ('lector', 'bibliotecario', 'director'))"
        );
        DB::statement(
            "ALTER TABLE users ADD CONSTRAINT users_status_check CHECK (status IN ('ACTIVA', 'DESHABILITADA'))"
        );
        DB::statement(
            "ALTER TABLE book_copies ADD CONSTRAINT book_copies_operational_status_check CHECK (operational_status IN ('ACTIVO', 'PERDIDO', 'DE_BAJA'))"
        );

        Schema::table('book_copies', function (Blueprint $table): void {
            $table->dropForeign(['book_id']);
        });

        Schema::table('book_copies', function (Blueprint $table): void {
            $table->foreign('book_id')
                ->references('id')
                ->on('books')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropForeign(['role_id']);
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->foreign('role_id')
                ->references('id')
                ->on('roles')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
        });

        Schema::table('donations', function (Blueprint $table): void {
            $table->dropForeign(['donor_id']);
        });

        Schema::table('donations', function (Blueprint $table): void {
            $table->foreign('donor_id')
                ->references('id')
                ->on('donors')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('ALTER TABLE roles DROP CONSTRAINT IF EXISTS roles_name_check');
        DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS users_status_check');
        DB::statement('ALTER TABLE book_copies DROP CONSTRAINT IF EXISTS book_copies_operational_status_check');

        Schema::table('book_copies', function (Blueprint $table): void {
            $table->dropForeign(['book_id']);
        });

        Schema::table('book_copies', function (Blueprint $table): void {
            $table->foreign('book_id')
                ->references('id')
                ->on('books')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropForeign(['role_id']);
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->foreign('role_id')
                ->references('id')
                ->on('roles')
                ->cascadeOnUpdate();
        });

        Schema::table('donations', function (Blueprint $table): void {
            $table->dropForeign(['donor_id']);
        });

        Schema::table('donations', function (Blueprint $table): void {
            $table->foreign('donor_id')
                ->references('id')
                ->on('donors')
                ->cascadeOnUpdate();
        });
    }
};
