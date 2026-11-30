<?php

declare(strict_types=1);

namespace Tests\Feature\Readers;

use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Incident;
use App\Models\Permission;
use App\Models\Reading;
use App\Models\Role;
use App\Models\Sanction;
use App\Models\SanctionRule;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * F6-T4 · CU-07: estado del lector y aislamiento por usuario.
 */
class ReaderStatusTest extends TestCase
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

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/my-status')->assertRedirect('/login');
    }

    public function test_all_three_roles_see_their_own_status(): void
    {
        foreach (['lector', 'bibliotecario', 'director'] as $roleKey) {
            $user = $this->userWithRole($roleKey);

            $this->actingAs($user)
                ->get('/my-status')
                ->assertOk()
                ->assertSee('Mi estado')
                ->assertSee($user->full_name)
                ->assertSee('Sin sanciones vigentes');
        }
    }

    public function test_a_reader_cannot_open_another_reader_status(): void
    {
        $reader = $this->userWithRole('lector');
        $other = $this->userWithRole('lector');

        $this->actingAs($reader)
            ->get('/readers/'.$other->id.'/status')
            ->assertForbidden();
    }

    public function test_staff_can_open_a_reader_status_from_the_reader_file(): void
    {
        $reader = $this->userWithRole('lector');

        foreach (['bibliotecario', 'director'] as $roleKey) {
            $staff = $this->userWithRole($roleKey);

            $this->actingAs($staff)
                ->get('/readers/'.$reader->id.'/status')
                ->assertOk()
                ->assertSee('Estado del lector')
                ->assertSee($reader->full_name);
        }
    }

    public function test_a_reader_only_sees_their_own_sanctions_and_readings(): void
    {
        $reader = $this->userWithRole('lector');
        $other = $this->userWithRole('lector');

        $incident = Incident::factory()->sanctioned()->create(['reader_user_id' => $reader->id]);
        $sanction = Sanction::factory()->forIncident($incident)->create([
            'conduct_snapshot' => 'Deterioro del ejemplar asignado',
        ]);
        $permission = Permission::query()->where('name', 'consult_catalog')->firstOrFail();
        $sanction->permissions()->attach($permission->id);

        $book = Book::factory()->create(['title' => 'Obra exclusiva del lector']);
        $copy = BookCopy::factory()->create(['book_id' => $book->id]);
        Reading::factory()->create([
            'reader_user_id' => $reader->id,
            'book_copy_id' => $copy->id,
        ]);

        $otherIncident = Incident::factory()->sanctioned()->create(['reader_user_id' => $other->id]);
        Sanction::factory()->forIncident($otherIncident)->create([
            'conduct_snapshot' => 'Sanción que no debe aparecer',
        ]);

        $this->actingAs($reader)
            ->get('/my-status')
            ->assertOk()
            ->assertSee('Deterioro del ejemplar asignado')
            ->assertSee('Obra exclusiva del lector')
            ->assertSee('Consultar el catálogo bibliográfico.')
            ->assertDontSee('Sanción que no debe aparecer')
            ->assertDontSee($other->full_name);

        $this->actingAs($other)
            ->get('/my-status')
            ->assertOk()
            ->assertSee('Sanción que no debe aparecer')
            ->assertDontSee('Deterioro del ejemplar asignado')
            ->assertDontSee('Obra exclusiva del lector');
    }

    public function test_a_temporary_suspension_shows_its_expiry_and_restrictions(): void
    {
        $reader = $this->userWithRole('lector');
        $incident = Incident::factory()->sanctioned()->create(['reader_user_id' => $reader->id]);
        $sanction = Sanction::factory()->forIncident($incident)->create([
            'conduct_snapshot' => 'Conducta grave',
            'measure_snapshot' => SanctionRule::MEASURE_SUSPENSION_TEMPORAL,
            'expires_at' => now()->addDays(15),
            'duration_days_snapshot' => 15,
        ]);

        $permission = Permission::query()->where('name', 'consult_availability')->firstOrFail();
        $sanction->permissions()->attach($permission->id);

        $this->actingAs($reader)
            ->get('/my-status')
            ->assertOk()
            ->assertSee('Suspensión temporal')
            ->assertSee('hasta '.now()->addDays(15)->format('d/m/Y'))
            ->assertSee('Consultar la disponibilidad de ejemplares.');
    }

    public function test_the_last_five_finalized_readings_are_shown(): void
    {
        $reader = $this->userWithRole('lector');

        foreach (range(1, 6) as $index) {
            $book = Book::factory()->create(['title' => 'Obra histórica '.$index]);
            $copy = BookCopy::factory()->create(['book_id' => $book->id]);
            Reading::factory()->finalized()->create([
                'reader_user_id' => $reader->id,
                'book_copy_id' => $copy->id,
                'finalized_at' => now()->subDays($index),
            ]);
        }

        $this->actingAs($reader)
            ->get('/my-status')
            ->assertOk()
            ->assertSee('Obra histórica 1')
            ->assertSee('Obra histórica 5')
            ->assertDontSee('Obra histórica 6');
    }

    public function test_a_disabled_account_is_clearly_marked(): void
    {
        $reader = $this->userWithRole('lector');
        $reader->forceFill(['status' => User::STATUS_DESHABILITADA])->save();

        $this->actingAs($reader)
            ->get('/my-status')
            ->assertOk()
            ->assertSee('Cuenta DESHABILITADA');
    }

    public function test_the_sidebar_and_dropdown_link_to_my_status(): void
    {
        $reader = $this->userWithRole('lector');

        $this->actingAs($reader)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Mi estado')
            ->assertSee(route('my-status'), false);
    }
}
