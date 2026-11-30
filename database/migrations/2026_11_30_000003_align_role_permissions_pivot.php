<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Convierte role_permissions en una pivote con PK compuesta, sin
     * surrogate id ni timestamps.
     */
    public function up(): void
    {
        Schema::disableForeignKeyConstraints();

        Schema::create('role_permissions_new', function (Blueprint $table): void {
            $table->foreignId('role_id')->constrained('roles')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreignId('permission_id')->constrained('permissions')->cascadeOnDelete()->cascadeOnUpdate();
            $table->primary(['role_id', 'permission_id']);
        });

        DB::table('role_permissions')
            ->select('role_id', 'permission_id')
            ->distinct()
            ->orderBy('role_id')
            ->chunk(500, function ($rows): void {
                DB::table('role_permissions_new')->insert(
                    $rows->map(fn ($row): array => [
                        'role_id' => $row->role_id,
                        'permission_id' => $row->permission_id,
                    ])->all()
                );
            });

        Schema::drop('role_permissions');
        Schema::rename('role_permissions_new', 'role_permissions');

        Schema::enableForeignKeyConstraints();
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();

        Schema::create('role_permissions_old', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('role_id')->constrained('roles')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreignId('permission_id')->constrained('permissions')->cascadeOnDelete()->cascadeOnUpdate();
            $table->timestamps();
            $table->unique(['role_id', 'permission_id']);
        });

        DB::table('role_permissions')
            ->select('role_id', 'permission_id')
            ->orderBy('role_id')
            ->chunk(500, function ($rows): void {
                DB::table('role_permissions_old')->insert(
                    $rows->map(fn ($row): array => [
                        'role_id' => $row->role_id,
                        'permission_id' => $row->permission_id,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ])->all()
                );
            });

        Schema::drop('role_permissions');
        Schema::rename('role_permissions_old', 'role_permissions');

        Schema::enableForeignKeyConstraints();
    }
};
