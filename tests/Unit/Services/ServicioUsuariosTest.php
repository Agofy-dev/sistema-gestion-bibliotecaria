<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Models\Role;
use App\Services\UserService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserServiceTest extends TestCase
{
    use RefreshDatabase;

    private function service(): UserService
    {
        return new UserService;
    }

    public function test_lector_role_is_first_or_created(): void
    {
        $role = $this->service()->lectorRole();

        $this->assertEquals('lector', $role->nombre);
        $this->assertEquals($role->id, $this->service()->lectorRole()->id);
    }

    public function test_resolve_role_id_for_super_admin(): void
    {
        $this->assertEquals(9, $this->service()->resolveRoleId(9, true));
    }

    public function test_resolve_role_id_defaults_to_lector(): void
    {
        $lector = $this->service()->lectorRole()->id;

        $this->assertEquals($lector, $this->service()->resolveRoleId(null, false));
        $this->assertEquals(5, $this->service()->resolveRoleId(null, false, 5));
    }

    public function test_sync_role_permissions(): void
    {
        $role = $this->service()->lectorRole();
        $perm = \App\Models\Permission::factory()->create();

        $this->service()->syncRolePermissions($role, [$perm->id]);

        $this->assertTrue($role->permissions()->whereKey($perm->id)->exists());
    }
}
