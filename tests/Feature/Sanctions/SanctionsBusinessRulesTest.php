<?php

declare(strict_types=1);

namespace Tests\Feature\Sanctions;

use App\Models\BookCopy;
use App\Models\Incident;
use App\Models\Permission;
use App\Models\Reading;
use App\Models\Role;
use App\Models\Sanction;
use App\Models\SanctionRule;
use App\Models\User;
use App\Services\SanctionService;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\SanctionRuleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

/**
 * F5-T10 · RN-10 (solo el Director sanciona y administra reglas) y
 * RN-11 (incidencia y sanción son registros separados).
 *
 * Pruebas de aceptación de la fase a través de HTTP y del servicio, con el
 * catálogo sembrado.
 */
class SanctionsBusinessRulesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->seed(PermissionSeeder::class);
        $this->seed(RolePermissionSeeder::class);
        $this->seed(SanctionRuleSeeder::class);
    }

    private function userWithRole(string $roleKey): User
    {
        return User::factory()->create([
            'role_id' => Role::byKey($roleKey)->id,
        ]);
    }

    /**
     * @param array<string, mixed> $overrides
     * @return array<string, mixed>
     */
    private function incidentPayload(User $reader, array $overrides = []): array
    {
        return array_merge([
            'reader_user_id' => $reader->id,
            'occurred_at' => now()->format('Y-m-d H:i:s'),
            'description' => 'El lector dañó una mesa de la sala.',
            'observations' => null,
        ], $overrides);
    }

    public function test_rn_10_only_the_director_registers_incidents_and_sanctions(): void
    {
        $reader = $this->userWithRole('lector');
        $rule = SanctionRule::query()->where('measure_type', SanctionRule::MEASURE_AMONESTACION)->firstOrFail();
        $existing = Incident::factory()->create();

        foreach (['bibliotecario', 'lector'] as $roleKey) {
            $user = $this->userWithRole($roleKey);

            $this->actingAs($user)->post('/incidents', $this->incidentPayload($reader))->assertForbidden();
            $this->actingAs($user)->post('/sanctions', [
                'incident_id' => $existing->id,
                'sanction_rule_id' => $rule->id,
            ])->assertForbidden();
        }

        $this->assertSame(1, Incident::count());
        $this->assertSame(0, Sanction::count());

        $director = $this->userWithRole('director');

        $this->actingAs($director)->post('/incidents', $this->incidentPayload($reader))
            ->assertSessionHasNoErrors();

        $this->assertSame(2, Incident::count());
    }

    public function test_rn_11_an_incident_can_be_closed_without_any_sanction(): void
    {
        $director = $this->userWithRole('director');
        $incident = Incident::factory()->pendingIncident()->create();

        $this->actingAs($director)
            ->patch(route('incidents.dismiss', $incident))
            ->assertSessionHas('success');

        $this->assertSame(Incident::STATUS_SIN_SANCION, $incident->fresh()->status);
        $this->assertSame(0, Sanction::count());
        $this->assertDatabaseHas('incidents', ['id' => $incident->id]);
    }

    public function test_the_sanction_keeps_snapshots_and_permissions_after_the_rule_changes(): void
    {
        $director = $this->userWithRole('director');
        $permission = Permission::query()->where('name', 'read_in_room')->firstOrFail();

        $rule = SanctionRule::factory()->restricting($permission)->create([
            'conduct' => 'Conducta original',
            'severity' => SanctionRule::SEVERITY_MEDIO,
        ]);
        $incident = Incident::factory()->pendingIncident()->create();

        $this->actingAs($director)->post('/sanctions', [
            'incident_id' => $incident->id,
            'sanction_rule_id' => $rule->id,
        ])->assertSessionHasNoErrors();

        $sanction = Sanction::firstOrFail();

        // La regla cambia después: conducta, gravedad y permisos.
        $this->actingAs($director)->put(route('sanction-rules.update', $rule), [
            'conduct' => 'Conducta cambiada',
            'severity' => SanctionRule::SEVERITY_ALTO,
            'measure_type' => SanctionRule::MEASURE_AMONESTACION,
            'duration_days' => null,
            'permissions' => [],
            'is_active' => 1,
        ])->assertSessionHasNoErrors();

        $sanction->refresh()->load('permissions');

        $this->assertSame('Conducta original', $sanction->conduct_snapshot);
        $this->assertSame(SanctionRule::SEVERITY_MEDIO, $sanction->severity_snapshot);
        $this->assertSame(['read_in_room'], $sanction->permissions->pluck('name')->all());
        $this->assertSame(0, $rule->fresh()->permissions()->count());
    }

    public function test_only_one_sanction_can_be_applied_per_incident(): void
    {
        $director = $this->userWithRole('director');
        $incident = Incident::factory()->pendingIncident()->create();
        $rule = SanctionRule::query()->where('is_active', true)->firstOrFail();

        $this->actingAs($director)->post('/sanctions', [
            'incident_id' => $incident->id,
            'sanction_rule_id' => $rule->id,
        ])->assertSessionHasNoErrors();

        $this->actingAs($director)->post('/sanctions', [
            'incident_id' => $incident->id,
            'sanction_rule_id' => $rule->id,
        ])->assertSessionHasErrors('incident_id');

        $this->assertSame(1, Sanction::count());
        $this->assertSame(Incident::STATUS_SANCIONADA, $incident->fresh()->status);
    }

    public function test_a_lifted_sanction_seals_the_closure_and_releases_the_reader(): void
    {
        $director = $this->userWithRole('director');
        $librarian = $this->userWithRole('bibliotecario');
        $reader = $this->userWithRole('lector');
        $copy = BookCopy::factory()->create();

        $permission = Permission::query()->where('name', 'read_in_room')->firstOrFail();
        $rule = SanctionRule::factory()->restricting($permission)->create();
        $incident = Incident::factory()->pendingIncident()->create(['reader_user_id' => $reader->id]);

        $this->actingAs($director)->post('/sanctions', [
            'incident_id' => $incident->id,
            'sanction_rule_id' => $rule->id,
        ])->assertSessionHasNoErrors();

        $sanction = Sanction::firstOrFail();

        // Restringido: no puede iniciar lectura.
        $this->actingAs($librarian)->post('/readings', [
            'reader_user_id' => $reader->id,
            'book_copy_id' => $copy->id,
        ])->assertSessionHasErrors('reader_user_id');
        $this->assertSame(0, Reading::count());

        $this->actingAs($director)->patch(route('sanctions.close', $sanction), [
            'outcome' => Sanction::STATUS_LEVANTADA,
        ])->assertSessionHasNoErrors();

        $sanction->refresh();
        $this->assertSame(Sanction::STATUS_LEVANTADA, $sanction->status);
        $this->assertNotNull($sanction->closed_at);
        $this->assertSame($director->id, $sanction->closed_by_user_id);

        // Liberado: la lectura vuelve a ser posible.
        $this->actingAs($librarian)->post('/readings', [
            'reader_user_id' => $reader->id,
            'book_copy_id' => $copy->id,
        ])->assertSessionHasNoErrors();
        $this->assertSame(1, Reading::count());
    }

    public function test_an_expired_suspension_becomes_completed_without_a_manual_closure(): void
    {
        $director = $this->userWithRole('director');
        $rule = SanctionRule::factory()->suspension(30)->create();
        $incident = Incident::factory()->pendingIncident()->create();

        $sanction = app(SanctionService::class)->apply($incident, $rule, $director);

        $sanction->update(['expires_at' => now()->subHour()]);

        Artisan::call('sanctions:expire');

        $sanction->refresh();

        $this->assertSame(Sanction::STATUS_CUMPLIDA, $sanction->status);
        $this->assertNull($sanction->closed_at);
        $this->assertNull($sanction->closed_by_user_id);
    }

    public function test_an_inactive_rule_cannot_be_used_to_sanction(): void
    {
        $director = $this->userWithRole('director');
        $incident = Incident::factory()->pendingIncident()->create();
        $rule = SanctionRule::query()->where('is_active', true)->firstOrFail();

        $this->actingAs($director)->put(route('sanction-rules.update', $rule), [
            'conduct' => $rule->conduct,
            'severity' => $rule->severity,
            'measure_type' => $rule->measure_type,
            'duration_days' => $rule->duration_days,
            'permissions' => [],
            'is_active' => 0,
        ])->assertSessionHasNoErrors();

        $this->actingAs($director)->post('/sanctions', [
            'incident_id' => $incident->id,
            'sanction_rule_id' => $rule->id,
        ])->assertSessionHasErrors('sanction_rule_id');

        $this->assertSame(0, Sanction::count());
        $this->assertSame(Incident::STATUS_PENDIENTE, $incident->fresh()->status);
    }

    public function test_a_staff_permission_cannot_be_restricted_by_a_rule(): void
    {
        $director = $this->userWithRole('director');
        $staffPermission = Permission::query()->where('name', 'manage_books')->firstOrFail();

        $this->actingAs($director)->post('/sanction-rules', [
            'conduct' => 'Conducta con permiso indebido',
            'severity' => SanctionRule::SEVERITY_BAJO,
            'measure_type' => SanctionRule::MEASURE_AMONESTACION,
            'duration_days' => null,
            'permissions' => [$staffPermission->id],
        ])->assertSessionHasErrors('permissions.0');

        $this->assertDatabaseMissing('sanction_rules', ['conduct' => 'Conducta con permiso indebido']);
    }

    public function test_a_reader_without_sanction_keeps_the_full_lector_permission_set(): void
    {
        $reader = $this->userWithRole('lector');

        $this->assertSame([], $reader->activeRestrictions());
        $this->assertTrue($reader->hasPermission('read_in_room'));

        foreach (Permission::LECTOR_PERMISSIONS as $permission) {
            $this->assertTrue($reader->hasPermission($permission), "El lector debe conservar {$permission}.");
        }
    }
}
