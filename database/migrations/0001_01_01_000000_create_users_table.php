<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Línea base de identidad (F1-T1).
 *
 * Crea los roles fijos del sistema y la tabla `usuarios`. Las columnas de
 * autenticación (`email`, `password`, `remember_token`, `email_verified_at`)
 * y las tablas de framework (`password_reset_tokens`, `sessions`) se
 * conservan en inglés por contrato de Laravel (ADR-0004).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table): void {
            $table->id();
            $table->string('nombre', 30)->unique();
            $table->string('descripcion', 255)->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('usuarios', function (Blueprint $table): void {
            $table->id();
            $table->string('primer_nombre');
            $table->string('segundo_nombre')->nullable();
            $table->string('primer_apellido');
            $table->string('segundo_apellido')->nullable();
            $table->string('cedula', 20)->unique();
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->foreignId('rol_id')
                ->constrained(table: 'roles', column: 'id')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->string('estado', 15)->default('ACTIVA');
            $table->timestamps();
            $table->softDeletes();

            $table->index('rol_id');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE roles ADD CONSTRAINT roles_nombre_check CHECK (nombre IN ('lector', 'bibliotecario', 'director'))");
            DB::statement("ALTER TABLE usuarios ADD CONSTRAINT usuarios_estado_check CHECK (estado IN ('ACTIVA', 'DESHABILITADA'))");
        }

        Schema::create('password_reset_tokens', function (Blueprint $table): void {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table): void {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('usuarios');
        Schema::dropIfExists('roles');
    }
};
