<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Alinea roles y permisos con el ER:
     * - roles.name pasa a ser el identificador fijo (lector|bibliotecario|director).
     * - se elimina roles.key/status.
     * - permissions.name pasa a ser el código fijo; se eliminan module/action.
     */
    public function up(): void
    {
        $roleMap = [
            'super_admin' => 'director',
            'admin' => 'bibliotecario',
            'lector' => 'lector',
        ];

        foreach (DB::table('roles')->get() as $role) {
            $newName = $roleMap[$role->key] ?? $role->key;
            $description = trim(($role->name ?? '').' — '.($role->description ?? ''), ' —');

            DB::table('roles')->where('id', $role->id)->update([
                'name' => $newName,
                'description' => $description,
            ]);
        }

        Schema::table('roles', function (Blueprint $table): void {
            $table->dropUnique('roles_key_unique');
        });

        Schema::table('roles', function (Blueprint $table): void {
            $table->dropColumn(['key', 'status']);
        });

        Schema::table('roles', function (Blueprint $table): void {
            $table->string('name', 30)->change();
            $table->string('description', 255)->nullable()->change();
            $table->unique('name');
        });

        Schema::table('permissions', function (Blueprint $table): void {
            $table->string('description', 255)->nullable()->after('name');
        });

        Schema::table('permissions', function (Blueprint $table): void {
            $table->dropUnique('permissions_module_action_unique');
        });

        Schema::table('permissions', function (Blueprint $table): void {
            $table->dropColumn(['module', 'action', 'deleted_at']);
        });

        Schema::table('permissions', function (Blueprint $table): void {
            $table->string('name', 60)->change();
            $table->unique('name');
        });
    }

    public function down(): void
    {
        Schema::table('permissions', function (Blueprint $table): void {
            $table->dropUnique('permissions_name_unique');
        });

        Schema::table('permissions', function (Blueprint $table): void {
            $table->string('module', 255)->default('general');
            $table->string('action', 255)->default('read');
            $table->softDeletes();
        });

        Schema::table('permissions', function (Blueprint $table): void {
            $table->dropColumn('description');
        });

        Schema::table('roles', function (Blueprint $table): void {
            $table->dropUnique('roles_name_unique');
        });

        Schema::table('roles', function (Blueprint $table): void {
            $table->string('key', 255)->nullable()->unique();
            $table->boolean('status')->default(true);
        });

        $reverse = [
            'director' => 'super_admin',
            'bibliotecario' => 'admin',
            'lector' => 'lector',
        ];

        foreach (DB::table('roles')->get() as $role) {
            DB::table('roles')->where('id', $role->id)->update([
                'key' => $reverse[$role->name] ?? $role->name,
            ]);
        }

        Schema::table('roles', function (Blueprint $table): void {
            $table->string('name')->change();
            $table->string('description')->nullable(false)->change();
        });
    }
};
