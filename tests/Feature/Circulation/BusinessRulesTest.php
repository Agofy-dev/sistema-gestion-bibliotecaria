<?php

declare(strict_types=1);

namespace Tests\Feature\Circulation;

use App\Models\BookCopy;
use App\Models\Inspection;
use App\Models\Reading;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * F4-T9 · Demostración de las reglas RN-02…RN-06 sobre la circulación.
 *
 * Cada test nombra la regla que protege para que el gate G4 pueda verificarse
 * por inspección directa.
 */
class BusinessRulesTest extends TestCase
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

    public function test_rn02_a_reader_cannot_hold_two_active_readings(): void
    {
        $librarian = $this->userWithRole('bibliotecario');
        $reader = $this->userWithRole('lector');

        $this->actingAs($librarian)->post('/readings', [
            'reader_user_id' => $reader->id,
            'book_copy_id' => BookCopy::factory()->create()->id,
        ])->assertRedirect();

        $this->actingAs($librarian)->post('/readings', [
            'reader_user_id' => $reader->id,
            'book_copy_id' => BookCopy::factory()->create()->id,
        ])->assertSessionHasErrors('reader_user_id');

        $this->assertSame(1, Reading::active()->count());
    }

    public function test_rn02_a_copy_cannot_be_in_two_active_readings(): void
    {
        $librarian = $this->userWithRole('bibliotecario');
        $copy = BookCopy::factory()->create();

        $this->actingAs($librarian)->post('/readings', [
            'reader_user_id' => $this->userWithRole('lector')->id,
            'book_copy_id' => $copy->id,
        ])->assertRedirect();

        $this->actingAs($librarian)->post('/readings', [
            'reader_user_id' => $this->userWithRole('lector')->id,
            'book_copy_id' => $copy->id,
        ])->assertSessionHasErrors('book_copy_id');

        $this->assertSame(1, Reading::active()->count());
    }

    public function test_rn02_the_database_also_rejects_a_second_active_reading(): void
    {
        $reader = User::factory()->create();
        $first = Reading::factory()
            ->forReader($reader)
            ->forCopy(BookCopy::factory()->create())
            ->create();

        $this->expectException(\Illuminate\Database\QueryException::class);

        DB::table('readings')->insert([
            'reader_user_id' => $reader->id,
            'book_copy_id' => BookCopy::factory()->create()->id,
            'registered_by_user_id' => $first->registered_by_user_id,
            'started_at' => now(),
            'finalized_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_rn09_the_schedule_does_not_block_out_of_hours_operations(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-11-30 03:15:00'));

        $librarian = $this->userWithRole('bibliotecario');
        $reader = $this->userWithRole('lector');

        $this->actingAs($librarian)->post('/readings', [
            'reader_user_id' => $reader->id,
            'book_copy_id' => BookCopy::factory()->create()->id,
        ])->assertRedirect();

        $this->actingAs($librarian)->get('/readings')->assertOk();
        $this->assertSame(1, Reading::active()->count());
    }

    public function test_rn03_an_active_reading_never_expires_with_time(): void
    {
        $librarian = $this->userWithRole('bibliotecario');

        $reading = Reading::factory()->create([
            'started_at' => now()->subYear(),
        ]);

        $this->travel(2)->years();

        $this->assertTrue($reading->fresh()->isActive());
        $this->assertSame(1, Reading::active()->count());
        $this->assertNull($reading->fresh()->finalized_at);

        $this->actingAs($librarian)
            ->get("/readings/{$reading->id}")
            ->assertOk()
            ->assertSee('Activa');
    }

    public function test_rn04_finalizing_creates_the_inspection_and_seals_the_reading(): void
    {
        $librarian = $this->userWithRole('bibliotecario');
        $reading = Reading::factory()->create();

        $this->actingAs($librarian)->patch("/readings/{$reading->id}/finalize", [
            'result' => Inspection::RESULT_BUENAS_CONDICIONES,
            'observations' => 'Sin novedades.',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $reading->refresh();

        $this->assertFalse($reading->isActive());
        $this->assertNotNull($reading->finalized_at);
        $this->assertSame(1, $reading->inspections()->count());
    }

    public function test_rn04_there_is_no_return_endpoint_without_inspection(): void
    {
        $this->assertFalse(Route::has('transactions.return'));
        $this->assertFalse(Route::has('readings.return'));

        $librarian = $this->userWithRole('bibliotecario');
        $reading = Reading::factory()->create();

        $this->actingAs($librarian)
            ->patch("/readings/{$reading->id}/finalize", ['result' => ''])
            ->assertSessionHasErrors('result');

        $this->assertTrue($reading->refresh()->isActive());
        $this->assertSame(0, $reading->inspections()->count());
    }

    public function test_rn05_restricted_copies_are_explicitly_flagged_in_inventory(): void
    {
        $ordinary = BookCopy::factory()->create();
        $restricted = BookCopy::factory()->restricted()->create();

        $this->assertFalse($ordinary->is_restricted);
        $this->assertTrue($restricted->is_restricted);

        $librarian = $this->userWithRole('bibliotecario');

        $this->actingAs($librarian)
            ->get('/book-copies?is_restricted=1')
            ->assertOk()
            ->assertSee($restricted->barcode)
            ->assertDontSee($ordinary->barcode);
    }

    public function test_rn06_only_the_director_operates_a_restricted_copy(): void
    {
        $librarian = $this->userWithRole('bibliotecario');
        $director = $this->userWithRole('director');
        $reader = $this->userWithRole('lector');
        $restricted = BookCopy::factory()->restricted()->create();

        $this->actingAs($librarian)->post('/readings', [
            'reader_user_id' => $reader->id,
            'book_copy_id' => $restricted->id,
        ])->assertForbidden();

        $this->actingAs($director)->post('/readings', [
            'reader_user_id' => $reader->id,
            'book_copy_id' => $restricted->id,
        ])->assertSessionHasNoErrors()->assertRedirect();

        $reading = Reading::firstOrFail();

        $this->actingAs($librarian)
            ->patch("/readings/{$reading->id}/finalize", ['result' => Inspection::RESULT_BUENAS_CONDICIONES])
            ->assertForbidden();

        $this->actingAs($director)
            ->patch("/readings/{$reading->id}/finalize", ['result' => Inspection::RESULT_BUENAS_CONDICIONES])
            ->assertSessionHasNoErrors()
            ->assertRedirect();
    }

    public function test_rn07_restricted_readings_are_audited(): void
    {
        $director = $this->userWithRole('director');
        $reader = $this->userWithRole('lector');
        $restricted = BookCopy::factory()->restricted()->create();

        $this->actingAs($director)->post('/readings', [
            'reader_user_id' => $reader->id,
            'book_copy_id' => $restricted->id,
        ])->assertRedirect();

        $this->assertDatabaseHas('activity_log', [
            'subject_type' => Reading::class,
            'causer_id' => $director->id,
        ]);
    }

    public function test_rn04_corrections_are_unique_and_belong_to_the_same_reading(): void
    {
        $librarian = $this->userWithRole('bibliotecario');
        $reading = Reading::factory()->finalized()->create();
        $original = Inspection::factory()->withDamage()->create(['reading_id' => $reading->id]);

        $this->actingAs($librarian)
            ->patch("/inspections/{$original->id}/correct", [
                'result' => Inspection::RESULT_BUENAS_CONDICIONES,
                'observations' => 'Daño superficial.',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $correction = Inspection::whereNotNull('corrects_inspection_id')->firstOrFail();
        $this->assertSame($reading->id, $correction->reading_id);

        $this->actingAs($librarian)
            ->patch("/inspections/{$original->id}/correct", [
                'result' => Inspection::RESULT_CON_DANOS,
            ])
            ->assertSessionHasErrors('result');

        $this->assertSame(2, Inspection::count());
    }

    public function test_a_lector_cannot_manage_readings_or_inspections(): void
    {
        $lector = $this->userWithRole('lector');
        $reading = Reading::factory()->finalized()->create();
        $inspection = Inspection::factory()->create(['reading_id' => $reading->id]);

        $this->actingAs($lector)->get('/readings')->assertForbidden();
        $this->actingAs($lector)->get('/readings/create')->assertForbidden();
        $this->actingAs($lector)->get("/readings/{$reading->id}")->assertForbidden();
        $this->actingAs($lector)
            ->patch("/readings/{$reading->id}/finalize", ['result' => Inspection::RESULT_BUENAS_CONDICIONES])
            ->assertForbidden();
        $this->actingAs($lector)
            ->patch("/inspections/{$inspection->id}/correct", ['result' => Inspection::RESULT_CON_DANOS])
            ->assertForbidden();
    }
}
