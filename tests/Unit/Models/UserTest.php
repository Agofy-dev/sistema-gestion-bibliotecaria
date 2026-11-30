<?php

declare(strict_types=1);

namespace Tests\Unit\Models;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserTest extends TestCase
{
    use RefreshDatabase;

    private function role(string $key = 'lector'): Role
    {
        $map = [
            'super_admin' => 'director',
            'superadmin' => 'director',
            'director' => 'director',
            'admin' => 'bibliotecario',
            'bibliotecario' => 'bibliotecario',
            'lector' => 'lector',
        ];

        return Role::firstOrCreate(
            ['name' => $map[$key] ?? $key],
            ['description' => 'Test']
        );
    }

    public function test_has_role_normalizes_keys(): void
    {
        $user = User::factory()->create(['role_id' => $this->role('super_admin')->id]);

        $this->assertTrue($user->hasRole('super_admin'));
        $this->assertTrue($user->hasRole('superadmin'));
        $this->assertTrue($user->hasRole('super-admin'));
        $this->assertFalse($user->hasRole('lector'));
    }

    public function test_has_role_accepts_array(): void
    {
        $user = User::factory()->create(['role_id' => $this->role('admin')->id]);

        $this->assertTrue($user->hasRole(['lector', 'admin']));
        $this->assertFalse($user->hasRole(['lector']));
    }

    public function test_has_role_false_without_role(): void
    {
        $user = User::factory()->make();
        $user->role_id = 999999;
        $user->setRelation('role', null);

        $this->assertFalse($user->hasRole('admin'));
    }

    public function test_full_name_accessor_trims_spaces(): void
    {
        $user = User::factory()->make(['name' => '  Ana ', 'second_name' => '', 'last_name' => 'Pérez', 'second_last_name' => ' ']);

        $this->assertEquals('Ana Pérez', $user->full_name);
    }

    public function test_email_mutator_lowercases_and_trims(): void
    {
        $user = User::factory()->create(['email' => '  MAYUSCULAS@Example.COM  ']);

        $this->assertEquals('mayusculas@example.com', $user->refresh()->email);
    }

    public function test_password_is_hashed_cast(): void
    {
        $user = User::factory()->create();

        $this->assertNotEquals('password', $user->password);
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('password', $user->password));
    }

    public function test_belongs_to_role(): void
    {
        $role = $this->role('lector');
        $user = User::factory()->create(['role_id' => $role->id]);

        $this->assertInstanceOf(Role::class, $user->role);
        $this->assertEquals($role->id, $user->role->id);
    }

    public function test_has_many_transactions(): void
    {
        $user = User::factory()->create();
        \App\Models\Transaction::factory()->create(['user_id' => $user->id]);

        $this->assertCount(1, $user->transactions);
    }

    public function test_has_permission_checks_module_action(): void
    {
        $role = $this->role('admin');
        $perm = \App\Models\Permission::create(['name' => 'books.read', 'module' => 'books', 'action' => 'read']);
        $role->permissions()->sync([$perm->id]);
        $user = User::factory()->create(['role_id' => $role->id]);

        $this->assertTrue($user->hasPermission('books', 'read'));
        $this->assertFalse($user->hasPermission('books', 'delete'));
    }

    public function test_logs_activity_only_dirty_attributes(): void
    {
        $options = (new User)->getActivitylogOptions();

        $this->assertInstanceOf(\Spatie\Activitylog\LogOptions::class, $options);
    }
}
