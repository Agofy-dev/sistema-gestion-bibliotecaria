<?php

declare(strict_types=1);

namespace Tests\Unit\Models;

use App\Models\Incident;
use App\Models\Permission;
use App\Models\Sanction;
use App\Models\SanctionRule;
use App\Models\User;
use App\Services\SanctionService;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * F5-T8 · Restricciones efectivas de sanciones vigentes (RF-20).
 */
class ActiveRestrictionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->seed(PermissionSeeder::class);
        $this->seed(RolePermissionSeeder::class);
    }

    private function reader(): User
    {
        return User::factory()->create();
    }

    private function sanctionRestricting(User $reader, string $permissionName): Sanction
    {
        $permission = Permission::query()->where('codigo', $permissionName)->firstOrFail();
        $rule = SanctionRule::factory()->restricting($permission)->create();

        $incident = Incident::factory()->pendingIncident()->create([
            'lector_id' => $reader->id,
        ]);

        return app(SanctionService::class)->apply($incident, $rule, User::factory()->create());
    }

    public function test_an_active_sanction_removes_the_permission_from_the_reader(): void
    {
        $reader = $this->reader();
        $before = $reader->effectivePermissions();

        $this->assertContains('read_in_room', $before);

        $this->sanctionRestricting($reader, 'read_in_room');

        $fresh = $reader->fresh();

        $this->assertSame(['read_in_room'], $fresh->activeRestrictions());
        $this->assertTrue($fresh->hasActiveRestriction('read_in_room'));
        $this->assertFalse($fresh->hasPermission('read_in_room'));
        $this->assertNotContains('read_in_room', $fresh->effectivePermissions());
        $this->assertContains('consult_catalog', $fresh->effectivePermissions());
    }

    public function test_a_lifted_sanction_restores_the_permission(): void
    {
        $reader = $this->reader();
        $director = User::factory()->create();
        $sanction = $this->sanctionRestricting($reader, 'read_in_room');

        app(SanctionService::class)->close($sanction, $director, Sanction::STATUS_LEVANTADA);

        $fresh = $reader->fresh();

        $this->assertSame([], $fresh->activeRestrictions());
        $this->assertTrue($fresh->hasPermission('read_in_room'));
    }

    public function test_a_completed_sanction_restores_the_permission(): void
    {
        $reader = $this->reader();
        $director = User::factory()->create();
        $sanction = $this->sanctionRestricting($reader, 'read_in_room');

        app(SanctionService::class)->close($sanction, $director, Sanction::STATUS_CUMPLIDA);

        $this->assertSame([], $reader->fresh()->activeRestrictions());
        $this->assertTrue($reader->fresh()->hasPermission('read_in_room'));
    }

    public function test_an_expired_sanction_restores_the_permission(): void
    {
        $reader = $this->reader();
        $sanction = $this->sanctionRestricting($reader, 'read_in_room');

        $sanction->update([
            'medida_instantanea' => SanctionRule::MEASURE_SUSPENSION_TEMPORAL,
            'dias_duracion_instantanea' => 30,
            'vence_en' => now()->subDay(),
        ]);

        app(SanctionService::class)->expireOverdue();

        $fresh = $reader->fresh();

        $this->assertSame([], $fresh->activeRestrictions());
        $this->assertTrue($fresh->hasPermission('read_in_room'));
    }

    public function test_restrictions_do_not_affect_other_readers(): void
    {
        $reader = $this->reader();
        $other = $this->reader();

        $this->sanctionRestricting($reader, 'read_in_room');

        $this->assertSame([], $other->fresh()->activeRestrictions());
        $this->assertTrue($other->fresh()->hasPermission('read_in_room'));
    }

    public function test_only_lector_permissions_can_be_restricted(): void
    {
        $reader = $this->reader();
        $this->sanctionRestricting($reader, 'read_in_room');

        $restrictions = $reader->fresh()->activeRestrictions();

        $this->assertEmpty(array_diff($restrictions, Permission::LECTOR_PERMISSIONS));
    }
}
