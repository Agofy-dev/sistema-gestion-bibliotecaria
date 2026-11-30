<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Alinea `users` con el ER lógico: nombres en inglés, cédula como
     * `identification_number`, estado textual y rol obligatorio.
     *
     * D1: `deleted_at` se conserva como extensión documentada.
     * D2: `telefono` se elimina; `suspended_until` se conserva de forma
     *     transitoria hasta que F5 retire el módulo de multas.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->renameColumn('name', 'first_name');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->renameColumn('second_name', 'middle_name');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->renameColumn('last_name', 'first_surname');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->renameColumn('second_last_name', 'second_surname');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->renameColumn('cedula', 'identification_number');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->string('identification_number', 20)->change();
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->string('status_text', 15)->default('ACTIVA')->after('status');
        });

        DB::table('users')->update([
            // `status` es boolean en PostgreSQL y 0/1 en SQLite: evaluar la
            // columna directamente es portable en ambos motores.
            'status_text' => DB::raw("CASE WHEN status THEN 'ACTIVA' ELSE 'DESHABILITADA' END"),
        ]);

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('status');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->renameColumn('status_text', 'status');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('telefono');
        });

        // Backfill de role_id antes de volverlo obligatorio. En una base nueva
        // la tabla está vacía; en desarrollo se usa el rol lector si existe.
        $fallbackRoleId = DB::table('roles')->where('key', 'lector')->value('id')
            ?? DB::table('roles')->value('id');

        if ($fallbackRoleId !== null) {
            DB::table('users')->whereNull('role_id')->update(['role_id' => $fallbackRoleId]);
        }

        Schema::table('users', function (Blueprint $table): void {
            $table->unsignedBigInteger('role_id')->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->unsignedBigInteger('role_id')->nullable()->change();
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->string('telefono', 255)->nullable()->after('identification_number');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->boolean('status_bool')->default(true);
        });

        DB::table('users')->update([
            'status_bool' => DB::raw("CASE WHEN status = 'ACTIVA' THEN true ELSE false END"),
        ]);

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('status');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->renameColumn('status_bool', 'status');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->string('identification_number', 255)->change();
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->renameColumn('first_name', 'name');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->renameColumn('middle_name', 'second_name');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->renameColumn('first_surname', 'last_name');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->renameColumn('second_surname', 'second_last_name');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->renameColumn('identification_number', 'cedula');
        });
    }
};
