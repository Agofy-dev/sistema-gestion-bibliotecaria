<?php

namespace Tests\Feature\Circulation;

use App\Models\Fine;
use App\Models\Role;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FineControllerTest extends TestCase
{
    use RefreshDatabase;

    private function createUserWithRole(string $roleKey): User
    {
        $this->seed(RoleSeeder::class);
        $this->seed(PermissionSeeder::class);
        $this->seed(RolePermissionSeeder::class);

        return User::factory()->create([
            'role_id' => Role::byKey($roleKey)->id,
        ]);
    }

    private function createFineForUser(User $user, array $overrides = []): Fine
    {
        return Fine::factory()
            ->monetaria()
            ->forUser($user)
            ->create(array_merge([
                'created_by' => $user->id,
            ], $overrides));
    }

    // ─────────────────────────────────────────────
    // A. RBAC / Auth (10 tests)
    // ─────────────────────────────────────────────

    public function test_guest_is_redirected_to_login_for_index(): void
    {
        $this->get('/fines')->assertRedirect('/login');
    }

    public function test_lector_cannot_access_fines_index(): void
    {
        $lector = $this->createUserWithRole('lector');

        $this->actingAs($lector)
            ->get('/fines')
            ->assertForbidden();
    }

    public function test_lector_cannot_access_create(): void
    {
        $lector = $this->createUserWithRole('lector');

        $this->actingAs($lector)
            ->get('/fines/create')
            ->assertForbidden();
    }

    public function test_lector_cannot_store(): void
    {
        $lector = $this->createUserWithRole('lector');

        $this->actingAs($lector)
            ->post('/fines', [
                'user_id' => $lector->id,
                'tipo' => Fine::TYPE_MONETARY,
                'monto' => 100,
                'motivo' => 'Multa de prueba',
                'status' => Fine::STATUS_PENDING,
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('fines', 0);
    }

    public function test_lector_cannot_view_show(): void
    {
        $lector = $this->createUserWithRole('lector');
        $fine = Fine::factory()->monetaria()->create(['created_by' => $lector->id]);

        $this->actingAs($lector)
            ->get("/fines/{$fine->id}")
            ->assertForbidden();
    }

    public function test_lector_cannot_access_edit(): void
    {
        $lector = $this->createUserWithRole('lector');
        $fine = Fine::factory()->monetaria()->create(['created_by' => $lector->id]);

        $this->actingAs($lector)
            ->get("/fines/{$fine->id}/edit")
            ->assertForbidden();
    }

    public function test_lector_cannot_update(): void
    {
        $lector = $this->createUserWithRole('lector');
        $fine = Fine::factory()->monetaria()->create(['created_by' => $lector->id]);

        $this->actingAs($lector)
            ->put("/fines/{$fine->id}", [
                'tipo' => Fine::TYPE_MONETARY,
                'monto' => 200,
                'motivo' => 'Actualización no autorizada',
                'status' => Fine::STATUS_PENDING,
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('fines', ['id' => $fine->id, 'monto' => 200]);
    }

    public function test_lector_cannot_destroy(): void
    {
        $lector = $this->createUserWithRole('lector');
        $fine = Fine::factory()->monetaria()->create(['created_by' => $lector->id]);

        $this->actingAs($lector)
            ->delete("/fines/{$fine->id}")
            ->assertForbidden();

        $this->assertDatabaseHas('fines', ['id' => $fine->id, 'deleted_at' => null]);
    }

    public function test_lector_cannot_pay(): void
    {
        $lector = $this->createUserWithRole('lector');
        $fine = Fine::factory()->activa()->monetaria()->create(['created_by' => $lector->id]);

        $this->actingAs($lector)
            ->post("/fines/{$fine->id}/pay")
            ->assertForbidden();
    }

    public function test_lector_cannot_waive(): void
    {
        $lector = $this->createUserWithRole('lector');
        $fine = Fine::factory()->activa()->monetaria()->create(['created_by' => $lector->id]);

        $this->actingAs($lector)
            ->post("/fines/{$fine->id}/waive")
            ->assertForbidden();
    }

    // ─────────────────────────────────────────────
    // B. Lectura con permiso (4 tests)
    // ─────────────────────────────────────────────

    public function test_director_can_view_index(): void
    {
        $admin = $this->createUserWithRole('director');
        Fine::factory()->count(3)->create(['created_by' => $admin->id]);

        $this->actingAs($admin)
            ->get('/fines')
            ->assertOk()
            ->assertSee('Sanciones');
    }

    public function test_director_can_view_create(): void
    {
        $admin = $this->createUserWithRole('director');

        $this->actingAs($admin)
            ->get('/fines/create')
            ->assertOk()
            ->assertSee('Nueva Sanción');
    }

    public function test_director_can_view_show(): void
    {
        $admin = $this->createUserWithRole('director');
        $fine = Fine::factory()->monetaria()->create(['created_by' => $admin->id, 'motivo' => 'Multa visible']);

        $this->actingAs($admin)
            ->get("/fines/{$fine->id}")
            ->assertOk()
            ->assertSee('Multa visible');
    }

    public function test_director_can_view_edit(): void
    {
        $admin = $this->createUserWithRole('director');
        $fine = Fine::factory()->monetaria()->create(['created_by' => $admin->id]);

        $this->actingAs($admin)
            ->get("/fines/{$fine->id}/edit")
            ->assertOk()
            ->assertSee('Editar Sanción');
    }

    // ─────────────────────────────────────────────
    // C. CRUD Básico (8 tests)
    // ─────────────────────────────────────────────

    public function test_store_creates_monetaria_pendiente(): void
    {
        $admin = $this->createUserWithRole('director');

        $response = $this->actingAs($admin)
            ->post('/fines', [
                'user_id' => $admin->id,
                'tipo' => Fine::TYPE_MONETARY,
                'monto' => 100,
                'motivo' => 'Multa por retraso',
                'status' => Fine::STATUS_PENDING,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('fines', [
            'user_id' => $admin->id,
            'tipo' => Fine::TYPE_MONETARY,
            'monto' => 100,
            'status' => Fine::STATUS_PENDING,
        ]);
    }

    public function test_store_creates_suspension_temporal_and_syncs_suspended_until(): void
    {
        $admin = $this->createUserWithRole('director');
        $user = $this->createUserWithRole('lector');

        $response = $this->actingAs($admin)
            ->post('/fines', [
                'user_id' => $user->id,
                'tipo' => Fine::TYPE_TEMPORARY_SUSPENSION,
                'dias_suspension' => 15,
                'motivo' => 'Suspensión temporal',
                'status' => Fine::STATUS_ACTIVE,
            ]);

        $response->assertSessionHasNoErrors()->assertRedirect();

        $fine = Fine::where('user_id', $user->id)->first();
        $this->assertEquals(Fine::TYPE_TEMPORARY_SUSPENSION, $fine->tipo);
        $this->assertEquals(15, $fine->dias_suspension);
        $this->assertNotNull($fine->suspension_hasta);
        $this->assertTrue(now()->addDays(15)->startOfDay()->lte(Carbon::parse($fine->suspension_hasta)));
        $this->assertTrue(now()->addDays(16)->startOfDay()->gt(Carbon::parse($fine->suspension_hasta)));

        $this->assertNotNull($user->refresh()->suspended_until);
    }

    public function test_store_creates_suspension_permanente_with_far_future(): void
    {
        $admin = $this->createUserWithRole('director');
        $user = $this->createUserWithRole('lector');
        $farFuture = Carbon::create(2099, 12, 31, 23, 59, 59);

        $this->actingAs($admin)
            ->post('/fines', [
                'user_id' => $user->id,
                'tipo' => Fine::TYPE_PERMANENT_SUSPENSION,
                'motivo' => 'Suspensión permanente',
                'status' => Fine::STATUS_ACTIVE,
            ])
            ->assertSessionHasNoErrors();

        $this->assertTrue($farFuture->equalTo($user->refresh()->suspended_until));
    }

    public function test_store_validation_fails_without_required_fields(): void
    {
        $admin = $this->createUserWithRole('director');

        $this->actingAs($admin)
            ->post('/fines', [])
            ->assertSessionHasErrors(['user_id', 'tipo', 'motivo', 'status']);

        $this->assertDatabaseCount('fines', 0);
    }

    public function test_store_validation_requires_monto_for_monetaria(): void
    {
        $admin = $this->createUserWithRole('director');

        $this->actingAs($admin)
            ->post('/fines', [
                'user_id' => $admin->id,
                'tipo' => Fine::TYPE_MONETARY,
                'motivo' => 'Sin monto',
                'status' => Fine::STATUS_PENDING,
            ])
            ->assertSessionHasErrors('monto');
    }

    public function test_store_validation_requires_dias_for_temporal(): void
    {
        $admin = $this->createUserWithRole('director');

        $this->actingAs($admin)
            ->post('/fines', [
                'user_id' => $admin->id,
                'tipo' => Fine::TYPE_TEMPORARY_SUSPENSION,
                'motivo' => 'Sin días',
                'status' => Fine::STATUS_ACTIVE,
            ])
            ->assertSessionHasErrors('dias_suspension');
    }

    public function test_update_modifies_fine_and_recalculates_suspension(): void
    {
        $admin = $this->createUserWithRole('director');
        $user = $this->createUserWithRole('lector');
        $fine = Fine::factory()->suspensionTemporal(10)->forUser($user)->create(['created_by' => $admin->id]);

        $this->actingAs($admin)
            ->put("/fines/{$fine->id}", [
                'user_id' => $user->id,
                'tipo' => Fine::TYPE_TEMPORARY_SUSPENSION,
                'dias_suspension' => 30,
                'motivo' => 'Actualizada',
                'status' => Fine::STATUS_ACTIVE,
            ])
            ->assertSessionHasNoErrors();

        $fine->refresh();
        $this->assertEquals(30, $fine->dias_suspension);
        $this->assertNotNull($fine->suspension_hasta);
    }

    public function test_destroy_soft_deletes_and_recalculates(): void
    {
        $admin = $this->createUserWithRole('director');
        $user = $this->createUserWithRole('lector');
        $fine = Fine::factory()->suspensionTemporal(15)->forUser($user)->create(['created_by' => $admin->id]);

        $this->actingAs($admin)
            ->delete("/fines/{$fine->id}")
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSoftDeleted($fine);
        $this->assertNull(Fine::find($fine->id));
        $this->assertNotNull(Fine::withTrashed()->find($fine->id));
    }

    // ─────────────────────────────────────────────
    // D. pay() y waive() (6 tests)
    // ─────────────────────────────────────────────

    public function test_pay_transitions_to_pagada_and_sets_fecha_pago(): void
    {
        $admin = $this->createUserWithRole('director');
        $user = $this->createUserWithRole('lector');
        $fine = Fine::factory()->activa()->monetaria()->forUser($user)->create(['created_by' => $admin->id]);

        $this->actingAs($admin)
            ->post("/fines/{$fine->id}/pay")
            ->assertRedirect()
            ->assertSessionHas('success');

        $fine->refresh();
        $this->assertEquals(Fine::STATUS_PAID, $fine->status);
        $this->assertNotNull($fine->fecha_pago);
        $this->assertTrue($fine->pagada);
    }

    public function test_pay_temporal_clears_suspension_when_no_other_active(): void
    {
        $admin = $this->createUserWithRole('director');
        $user = $this->createUserWithRole('lector');

        $this->actingAs($admin)
            ->post('/fines', [
                'user_id' => $user->id,
                'tipo' => Fine::TYPE_TEMPORARY_SUSPENSION,
                'dias_suspension' => 15,
                'motivo' => 'Suspensión temporal',
                'status' => Fine::STATUS_ACTIVE,
            ]);

        $fine = Fine::where('user_id', $user->id)->first();
        $this->assertNotNull($user->refresh()->suspended_until);

        $this->actingAs($admin)
            ->post("/fines/{$fine->id}/pay")
            ->assertSessionHas('success');

        $this->assertNull($user->refresh()->suspended_until);
    }

    public function test_waive_transitions_to_condonada_and_recalculates(): void
    {
        $admin = $this->createUserWithRole('director');
        $user = $this->createUserWithRole('lector');
        $fine = Fine::factory()->activa()->monetaria()->forUser($user)->create(['created_by' => $admin->id]);

        $this->actingAs($admin)
            ->post("/fines/{$fine->id}/waive")
            ->assertRedirect()
            ->assertSessionHas('success');

        $fine->refresh();
        $this->assertEquals(Fine::STATUS_WAIVED, $fine->status);
    }

    public function test_pay_returns_422_if_already_pagada(): void
    {
        $admin = $this->createUserWithRole('director');
        $fine = Fine::factory()->pagada()->monetaria()->create(['created_by' => $admin->id]);

        $this->actingAs($admin)
            ->post("/fines/{$fine->id}/pay")
            ->assertStatus(422);
    }

    public function test_pay_returns_422_if_already_condonada(): void
    {
        $admin = $this->createUserWithRole('director');
        $fine = Fine::factory()->condonada()->monetaria()->create(['created_by' => $admin->id]);

        $this->actingAs($admin)
            ->post("/fines/{$fine->id}/pay")
            ->assertStatus(422);
    }

    public function test_waive_returns_422_if_already_pagada(): void
    {
        $admin = $this->createUserWithRole('director');
        $fine = Fine::factory()->pagada()->monetaria()->create(['created_by' => $admin->id]);

        $this->actingAs($admin)
            ->post("/fines/{$fine->id}/waive")
            ->assertStatus(422);
    }

    // ─────────────────────────────────────────────
    // E. Sincronización de Suspensión (4 tests)
    // ─────────────────────────────────────────────

    public function test_temporal_keeps_max_when_multiple_fines(): void
    {
        $admin = $this->createUserWithRole('director');
        $user = $this->createUserWithRole('lector');

        $this->actingAs($admin)
            ->post('/fines', [
                'user_id' => $user->id,
                'tipo' => Fine::TYPE_TEMPORARY_SUSPENSION,
                'dias_suspension' => 10,
                'motivo' => 'Primera suspensión',
                'status' => Fine::STATUS_ACTIVE,
            ]);

        $this->actingAs($admin)
            ->post('/fines', [
                'user_id' => $user->id,
                'tipo' => Fine::TYPE_TEMPORARY_SUSPENSION,
                'dias_suspension' => 30,
                'motivo' => 'Segunda suspensión',
                'status' => Fine::STATUS_ACTIVE,
            ]);

        $fine30 = Fine::where('user_id', $user->id)
            ->where('dias_suspension', 30)
            ->first();

        $this->assertTrue(now()->addDays(29)->lte(Carbon::parse($user->refresh()->suspended_until)));

        $this->actingAs($admin)
            ->post("/fines/{$fine30->id}/pay")
            ->assertSessionHas('success');

        $this->assertTrue(now()->addDays(9)->lte(Carbon::parse($user->refresh()->suspended_until)));
        $this->assertTrue(now()->addDays(11)->gte(Carbon::parse($user->refresh()->suspended_until)));
    }

    public function test_permanente_overrides_temporal(): void
    {
        $admin = $this->createUserWithRole('director');
        $user = $this->createUserWithRole('lector');
        $farFuture = Carbon::create(2099, 12, 31, 23, 59, 59);

        $this->actingAs($admin)
            ->post('/fines', [
                'user_id' => $user->id,
                'tipo' => Fine::TYPE_TEMPORARY_SUSPENSION,
                'dias_suspension' => 15,
                'motivo' => 'Temporal',
                'status' => Fine::STATUS_ACTIVE,
            ]);

        $this->actingAs($admin)
            ->post('/fines', [
                'user_id' => $user->id,
                'tipo' => Fine::TYPE_PERMANENT_SUSPENSION,
                'motivo' => 'Permanente',
                'status' => Fine::STATUS_ACTIVE,
            ]);

        $this->assertTrue($farFuture->format('Y-m-d') === $user->refresh()->suspended_until->format('Y-m-d'));
    }

    public function test_update_changing_user_recalculates_both_users(): void
    {
        $admin = $this->createUserWithRole('director');
        $userA = $this->createUserWithRole('lector');
        $userB = $this->createUserWithRole('lector');

        $this->actingAs($admin)
            ->post('/fines', [
                'user_id' => $userA->id,
                'tipo' => Fine::TYPE_TEMPORARY_SUSPENSION,
                'dias_suspension' => 20,
                'motivo' => 'Suspensión para A',
                'status' => Fine::STATUS_ACTIVE,
            ]);

        $fine = Fine::where('user_id', $userA->id)->first();

        $this->assertNotNull($userA->refresh()->suspended_until);
        $this->assertNull($userB->refresh()->suspended_until);

        $this->actingAs($admin)
            ->put("/fines/{$fine->id}", [
                'user_id' => $userB->id,
                'tipo' => Fine::TYPE_TEMPORARY_SUSPENSION,
                'dias_suspension' => 20,
                'motivo' => 'Transferida',
                'status' => Fine::STATUS_ACTIVE,
            ])
            ->assertSessionHasNoErrors();

        $this->assertNull($userA->refresh()->suspended_until);
        $this->assertNotNull($userB->refresh()->suspended_until);
    }

    public function test_soft_deleted_fine_excluded_from_recalculate(): void
    {
        $admin = $this->createUserWithRole('director');
        $user = $this->createUserWithRole('lector');

        $this->actingAs($admin)
            ->post('/fines', [
                'user_id' => $user->id,
                'tipo' => Fine::TYPE_TEMPORARY_SUSPENSION,
                'dias_suspension' => 25,
                'motivo' => 'Suspensión temporal',
                'status' => Fine::STATUS_ACTIVE,
            ]);

        $fine = Fine::where('user_id', $user->id)->first();
        $this->assertNotNull($user->refresh()->suspended_until);

        $this->actingAs($admin)
            ->delete("/fines/{$fine->id}")
            ->assertSessionHas('success');

        $this->assertNull($user->refresh()->suspended_until);
    }

    // ─────────────────────────────────────────────
    // F. Filtros y búsqueda en index (7 tests)
    // ─────────────────────────────────────────────

    public function test_index_filters_by_search_motivo(): void
    {
        $admin = $this->createUserWithRole('director');
        $match = $this->createFineForUser($admin, ['motivo' => 'Motivo Unicornio XYZ123']);
        $other = $this->createFineForUser($admin, ['motivo' => 'Motivo Comun Sin Coincidencia']);

        $this->actingAs($admin)
            ->get('/fines?search=Unicornio XYZ123')
            ->assertOk()
            ->assertViewHas('fines', function ($paginator) use ($match, $other): bool {
                $ids = $paginator->pluck('id');

                return $ids->contains($match->id) && ! $ids->contains($other->id);
            });
    }

    public function test_index_filters_by_search_user_name(): void
    {
        $admin = $this->createUserWithRole('director');
        $buscable = User::factory()->create(['name' => 'Usuario Buscable Filtros']);
        $match = $this->createFineForUser($buscable, ['motivo' => 'Multa buscable', 'created_by' => $admin->id]);
        $other = $this->createFineForUser($admin, ['motivo' => 'Multa no relacionada']);

        $this->actingAs($admin)
            ->get('/fines?search=Buscable Filtros')
            ->assertOk()
            ->assertSee('Usuario Buscable Filtros')
            ->assertViewHas('fines', function ($paginator) use ($match, $other): bool {
                $ids = $paginator->pluck('id');

                return $ids->contains($match->id) && ! $ids->contains($other->id);
            });
    }

    public function test_index_filters_by_search_user_email(): void
    {
        $admin = $this->createUserWithRole('director');
        $buscable = User::factory()->create(['email' => 'buscable.filtros@example.com']);
        $match = $this->createFineForUser($buscable, ['motivo' => 'Multa por email', 'created_by' => $admin->id]);
        $other = $this->createFineForUser($admin, ['motivo' => 'Otra multa']);

        $this->actingAs($admin)
            ->get('/fines?search=buscable.filtros@example.com')
            ->assertOk()
            ->assertViewHas('fines', function ($paginator) use ($match, $other): bool {
                $ids = $paginator->pluck('id');

                return $ids->contains($match->id) && ! $ids->contains($other->id);
            });
    }

    public function test_index_filters_by_tipo(): void
    {
        $admin = $this->createUserWithRole('director');
        $monetaria = $this->createFineForUser($admin, ['tipo' => Fine::TYPE_MONETARY]);
        $temporal = Fine::factory()->suspensionTemporal(10)->forUser($admin)->create(['created_by' => $admin->id]);

        $this->actingAs($admin)
            ->get('/fines?tipo='.Fine::TYPE_MONETARY)
            ->assertOk()
            ->assertViewHas('fines', function ($paginator) use ($monetaria, $temporal): bool {
                $ids = $paginator->pluck('id');

                return $ids->contains($monetaria->id) && ! $ids->contains($temporal->id);
            });
    }

    public function test_index_filters_by_status(): void
    {
        $admin = $this->createUserWithRole('director');
        $pendiente = $this->createFineForUser($admin, ['status' => Fine::STATUS_PENDING]);
        $pagada = Fine::factory()->pagada()->monetaria()->forUser($admin)->create(['created_by' => $admin->id]);

        $this->actingAs($admin)
            ->get('/fines?status='.Fine::STATUS_PAID)
            ->assertOk()
            ->assertViewHas('fines', function ($paginator) use ($pendiente, $pagada): bool {
                $ids = $paginator->pluck('id');

                return $ids->contains($pagada->id) && ! $ids->contains($pendiente->id);
            });
    }

    public function test_index_combines_search_tipo_and_status(): void
    {
        $admin = $this->createUserWithRole('director');
        $match = $this->createFineForUser($admin, [
            'motivo' => 'Combinada Dragonfly 789',
            'tipo' => Fine::TYPE_MONETARY,
            'status' => Fine::STATUS_PENDING,
        ]);
        $wrongStatus = Fine::factory()->pagada()->monetaria()->forUser($admin)->create([
            'motivo' => 'Combinada Dragonfly 789',
            'created_by' => $admin->id,
        ]);
        $wrongTipo = Fine::factory()->suspensionTemporal(10)->forUser($admin)->create([
            'motivo' => 'Combinada Dragonfly 789',
            'created_by' => $admin->id,
        ]);

        $query = http_build_query([
            'search' => 'Dragonfly 789',
            'tipo' => Fine::TYPE_MONETARY,
            'status' => Fine::STATUS_PENDING,
        ]);

        $this->actingAs($admin)
            ->get("/fines?{$query}")
            ->assertOk()
            ->assertViewHas('filters')
            ->assertViewHas('fines', function ($paginator) use ($match, $wrongStatus, $wrongTipo): bool {
                $ids = $paginator->pluck('id');

                return $ids->contains($match->id)
                    && ! $ids->contains($wrongStatus->id)
                    && ! $ids->contains($wrongTipo->id);
            });
    }

    public function test_index_validates_filters(): void
    {
        $admin = $this->createUserWithRole('director');

        $this->actingAs($admin)
            ->get('/fines?tipo=INVALIDO')
            ->assertSessionHasErrors('tipo');

        $this->actingAs($admin)
            ->get('/fines?status=INVALIDO')
            ->assertSessionHasErrors('status');

        $this->actingAs($admin)
            ->get('/fines?search='.str_repeat('a', 101))
            ->assertSessionHasErrors('search');
    }
}
