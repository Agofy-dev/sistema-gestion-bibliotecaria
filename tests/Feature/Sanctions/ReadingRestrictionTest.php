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
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * F5-T8 · Una sanción VIGENTE bloquea la lectura en sala del Lector (RF-20).
 */
class ReadingRestrictionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->seed(PermissionSeeder::class);
        $this->seed(RolePermissionSeeder::class);
    }

    private function userWithRole(string $roleKey): User
    {
        return User::factory()->create([
            'role_id' => Role::byKey($roleKey)->id,
        ]);
    }

    private function applySanction(User $reader, User $director, string $permissionName): Sanction
    {
        $permission = Permission::query()->where('name', $permissionName)->firstOrFail();
        $rule = SanctionRule::factory()->restricting($permission)->create();
        $incident = Incident::factory()->pendingIncident()->create([
            'reader_user_id' => $reader->id,
        ]);

        return app(SanctionService::class)->apply($incident, $rule, $director);
    }

    public function test_a_reader_with_an_active_restriction_cannot_start_a_reading(): void
    {
        $librarian = $this->userWithRole('bibliotecario');
        $director = $this->userWithRole('director');
        $reader = $this->userWithRole('lector');
        $copy = BookCopy::factory()->create();

        $this->applySanction($reader, $director, 'read_in_room');

        $this->actingAs($librarian)->post('/readings', [
            'reader_user_id' => $reader->id,
            'book_copy_id' => $copy->id,
        ])->assertSessionHasErrors('reader_user_id');

        $this->assertSame(0, Reading::count());
    }

    public function test_the_reading_is_allowed_after_the_sanction_is_lifted(): void
    {
        $librarian = $this->userWithRole('bibliotecario');
        $director = $this->userWithRole('director');
        $reader = $this->userWithRole('lector');
        $copy = BookCopy::factory()->create();

        $sanction = $this->applySanction($reader, $director, 'read_in_room');

        app(SanctionService::class)->close($sanction, $director, Sanction::STATUS_LEVANTADA);

        $this->actingAs($librarian)->post('/readings', [
            'reader_user_id' => $reader->id,
            'book_copy_id' => $copy->id,
        ])->assertSessionHasNoErrors();

        $this->assertSame(1, Reading::count());
    }

    public function test_the_reading_is_allowed_after_the_sanction_expires(): void
    {
        $librarian = $this->userWithRole('bibliotecario');
        $director = $this->userWithRole('director');
        $reader = $this->userWithRole('lector');
        $copy = BookCopy::factory()->create();

        $sanction = $this->applySanction($reader, $director, 'read_in_room');
        $sanction->update([
            'measure_snapshot' => SanctionRule::MEASURE_SUSPENSION_TEMPORAL,
            'duration_days_snapshot' => 30,
            'expires_at' => now()->subDay(),
        ]);

        app(SanctionService::class)->expireOverdue();

        $this->actingAs($librarian)->post('/readings', [
            'reader_user_id' => $reader->id,
            'book_copy_id' => $copy->id,
        ])->assertSessionHasNoErrors();

        $this->assertSame(1, Reading::count());
    }

    public function test_a_restriction_on_another_permission_does_not_block_reading(): void
    {
        $librarian = $this->userWithRole('bibliotecario');
        $director = $this->userWithRole('director');
        $reader = $this->userWithRole('lector');
        $copy = BookCopy::factory()->create();

        $this->applySanction($reader, $director, 'consult_availability');

        $this->actingAs($librarian)->post('/readings', [
            'reader_user_id' => $reader->id,
            'book_copy_id' => $copy->id,
        ])->assertSessionHasNoErrors();

        $this->assertSame(1, Reading::count());
    }

    public function test_the_reading_form_marks_the_restricted_reader_and_blocks_the_option(): void
    {
        $librarian = $this->userWithRole('bibliotecario');
        $director = $this->userWithRole('director');
        $reader = $this->userWithRole('lector');
        BookCopy::factory()->create();

        $this->applySanction($reader, $director, 'read_in_room');

        $this->actingAs($librarian)->get('/readings/create')
            ->assertOk()
            ->assertSee('RESTRINGIDO por sanción')
            ->assertSee('disabled', false);
    }
}
