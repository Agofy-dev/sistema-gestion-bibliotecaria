<?php

declare(strict_types=1);

namespace Tests\Feature\Sanctions;

use App\Models\BookCopy;
use App\Models\Incident;
use App\Models\Reading;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\SanctionRuleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * F5-T5 · Incidencias: solo el Director registra y decide (RN-10, RN-11).
 */
class IncidentControllerTest extends TestCase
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
     * @return array<string, mixed>
     */
    private function payload(User $reader, array $overrides = []): array
    {
        return array_merge([
            'reader_user_id' => $reader->id,
            'occurred_at' => now()->format('Y-m-d H:i:s'),
            'description' => 'El lector rayó la mesa de lectura.',
            'observations' => null,
        ], $overrides);
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/incidents')->assertRedirect('/login');
        $this->post('/incidents', [])->assertRedirect('/login');
    }

    public function test_bibliotecario_and_lector_cannot_access_incidents(): void
    {
        $librarian = $this->userWithRole('bibliotecario');
        $lector = $this->userWithRole('lector');

        foreach ([$librarian, $lector] as $user) {
            $this->actingAs($user)->get('/incidents')->assertForbidden();
            $this->actingAs($user)->get('/incidents/create')->assertForbidden();
            $this->actingAs($user)->post('/incidents', $this->payload($lector))->assertForbidden();
        }

        $this->assertSame(0, Incident::count());
    }

    public function test_the_director_registers_an_incident_and_it_starts_pending(): void
    {
        $director = $this->userWithRole('director');
        $reader = $this->userWithRole('lector');

        $response = $this->actingAs($director)->post('/incidents', $this->payload($reader));

        $incident = Incident::firstOrFail();

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('incidents.show', $incident));

        $this->assertSame(Incident::STATUS_PENDIENTE, $incident->status);
        $this->assertSame($reader->id, $incident->reader_user_id);
        $this->assertSame($director->id, $incident->registered_by_user_id);
        $this->assertNull($incident->sanction);
        $this->assertSame(
            1,
            \DB::table('activity_log')
                ->where('subject_type', Incident::class)
                ->where('subject_id', $incident->id)
                ->where('description', 'like', 'Incidencia registrada%')
                ->count()
        );
    }

    public function test_the_director_sees_the_index_create_and_show_views(): void
    {
        $director = $this->userWithRole('director');
        $incident = Incident::factory()->create([
            'registered_by_user_id' => $director->id,
        ]);

        $this->actingAs($director)->get('/incidents')
            ->assertOk()
            ->assertSee('Incidencias');

        $this->actingAs($director)->get('/incidents/create')
            ->assertOk()
            ->assertSee('Registrar incidencia');

        $this->actingAs($director)->get(route('incidents.show', $incident))
            ->assertOk()
            ->assertSee('Detalle de la incidencia');
    }

    public function test_closing_without_sanction_marks_the_incident_and_creates_nothing(): void
    {
        $director = $this->userWithRole('director');
        $incident = Incident::factory()->pendingIncident()->create([
            'registered_by_user_id' => $director->id,
        ]);

        $this->actingAs($director)
            ->patch(route('incidents.dismiss', $incident))
            ->assertRedirect(route('incidents.show', $incident))
            ->assertSessionHas('success');

        $this->assertSame(Incident::STATUS_SIN_SANCION, $incident->fresh()->status);
        $this->assertSame(0, \DB::table('sanctions')->count());
    }

    public function test_a_sanctioned_incident_cannot_be_dismissed(): void
    {
        $director = $this->userWithRole('director');
        $incident = Incident::factory()->sanctioned()->create();

        $this->actingAs($director)
            ->patch(route('incidents.dismiss', $incident))
            ->assertRedirect(route('incidents.show', $incident))
            ->assertSessionHas('error');

        $this->assertSame(Incident::STATUS_SANCIONADA, $incident->fresh()->status);
    }

    public function test_an_incoherent_reading_and_copy_pair_is_rejected(): void
    {
        $director = $this->userWithRole('director');
        $reader = $this->userWithRole('lector');
        $copy = BookCopy::factory()->create();
        $otherCopy = BookCopy::factory()->create();

        $reading = Reading::factory()->create([
            'reader_user_id' => $reader->id,
            'book_copy_id' => $copy->id,
            'registered_by_user_id' => $director->id,
        ]);

        $this->actingAs($director)->post('/incidents', $this->payload($reader, [
            'reading_id' => $reading->id,
            'book_copy_id' => $otherCopy->id,
        ]))->assertSessionHasErrors('book_copy_id');

        $this->assertSame(0, Incident::count());
    }

    public function test_a_reading_from_another_reader_is_rejected(): void
    {
        $director = $this->userWithRole('director');
        $reader = $this->userWithRole('lector');
        $otherReader = $this->userWithRole('lector');
        $copy = BookCopy::factory()->create();

        $reading = Reading::factory()->create([
            'reader_user_id' => $otherReader->id,
            'book_copy_id' => $copy->id,
            'registered_by_user_id' => $director->id,
        ]);

        $this->actingAs($director)->post('/incidents', $this->payload($reader, [
            'reading_id' => $reading->id,
            'book_copy_id' => $copy->id,
        ]))->assertSessionHasErrors('reading_id');

        $this->assertSame(0, Incident::count());
    }

    public function test_the_reader_must_have_the_lector_role(): void
    {
        $director = $this->userWithRole('director');
        $librarian = $this->userWithRole('bibliotecario');

        $this->actingAs($director)
            ->post('/incidents', $this->payload($librarian))
            ->assertSessionHasErrors('reader_user_id');

        $this->assertSame(0, Incident::count());
    }

    public function test_the_occurrence_cannot_be_in_the_future(): void
    {
        $director = $this->userWithRole('director');
        $reader = $this->userWithRole('lector');

        $this->actingAs($director)
            ->post('/incidents', $this->payload($reader, [
                'occurred_at' => now()->addDay()->format('Y-m-d H:i:s'),
            ]))
            ->assertSessionHasErrors('occurred_at');

        $this->assertSame(0, Incident::count());
    }

    public function test_an_incident_without_reading_or_copy_is_accepted(): void
    {
        $director = $this->userWithRole('director');
        $reader = $this->userWithRole('lector');

        $this->actingAs($director)
            ->post('/incidents', $this->payload($reader))
            ->assertSessionHasNoErrors();

        $incident = Incident::firstOrFail();
        $this->assertNull($incident->reading_id);
        $this->assertNull($incident->book_copy_id);
    }
}
