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
use Tests\TestCase;

class ReadingControllerTest extends TestCase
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
        $this->get('/readings')->assertRedirect('/login');
        $this->post('/readings', [])->assertRedirect('/login');
    }

    public function test_a_lector_cannot_access_the_reading_management(): void
    {
        $lector = $this->userWithRole('lector');
        $reader = $this->userWithRole('lector');
        $copy = BookCopy::factory()->create();

        $this->actingAs($lector)->get('/readings')->assertForbidden();
        $this->actingAs($lector)->get('/readings/create')->assertForbidden();
        $this->actingAs($lector)->post('/readings', [
            'reader_user_id' => $reader->id,
            'book_copy_id' => $copy->id,
        ])->assertForbidden();

        $this->assertSame(0, Reading::count());
    }

    public function test_a_bibliotecario_registers_a_reading(): void
    {
        $librarian = $this->userWithRole('bibliotecario');
        $reader = $this->userWithRole('lector');
        $copy = BookCopy::factory()->create();

        $response = $this->actingAs($librarian)->post('/readings', [
            'reader_user_id' => $reader->id,
            'book_copy_id' => $copy->id,
        ]);

        $reading = Reading::firstOrFail();

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('readings.show', $reading));

        $this->assertSame($reader->id, $reading->reader_user_id);
        $this->assertSame($copy->id, $reading->book_copy_id);
        $this->assertSame($librarian->id, $reading->registered_by_user_id);
        $this->assertTrue($reading->isActive());
    }

    public function test_a_second_active_reading_of_the_same_reader_returns_422(): void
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

        $this->assertSame(1, Reading::count());
    }

    public function test_a_second_active_reading_of_the_same_copy_returns_422(): void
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

        $this->assertSame(1, Reading::count());
    }

    public function test_a_bibliotecario_cannot_register_a_restricted_copy(): void
    {
        $librarian = $this->userWithRole('bibliotecario');

        $this->actingAs($librarian)->post('/readings', [
            'reader_user_id' => $this->userWithRole('lector')->id,
            'book_copy_id' => BookCopy::factory()->restricted()->create()->id,
        ])->assertForbidden();

        $this->assertSame(0, Reading::count());
    }

    public function test_the_director_can_register_a_restricted_copy(): void
    {
        $director = $this->userWithRole('director');

        $response = $this->actingAs($director)->post('/readings', [
            'reader_user_id' => $this->userWithRole('lector')->id,
            'book_copy_id' => BookCopy::factory()->restricted()->create()->id,
        ]);

        $response->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame(1, Reading::count());
    }

    public function test_a_reading_is_finalized_with_its_inspection(): void
    {
        $librarian = $this->userWithRole('bibliotecario');
        $reading = Reading::factory()->create();

        $response = $this->actingAs($librarian)->patch("/readings/{$reading->id}/finalize", [
            'result' => Inspection::RESULT_CON_DANOS,
            'observations' => 'Cubierta deteriorada.',
        ]);

        $response->assertSessionHasNoErrors()->assertRedirect(route('readings.show', $reading));

        $reading->refresh();

        $this->assertFalse($reading->isActive());
        $this->assertSame(1, $reading->inspections()->count());
        $this->assertSame(Inspection::RESULT_CON_DANOS, $reading->inspections()->first()->result);
    }

    public function test_finalizing_requires_an_inspection_result(): void
    {
        $librarian = $this->userWithRole('bibliotecario');
        $reading = Reading::factory()->create();

        $this->actingAs($librarian)
            ->patch("/readings/{$reading->id}/finalize", [])
            ->assertSessionHasErrors('result');

        $this->assertTrue($reading->refresh()->isActive());
    }

    public function test_a_lector_cannot_finalize_a_reading(): void
    {
        $lector = $this->userWithRole('lector');
        $reading = Reading::factory()->create();

        $this->actingAs($lector)
            ->patch("/readings/{$reading->id}/finalize", ['result' => Inspection::RESULT_BUENAS_CONDICIONES])
            ->assertForbidden();

        $this->assertTrue($reading->refresh()->isActive());
    }

    public function test_a_bibliotecario_cannot_finalize_a_restricted_copy(): void
    {
        $librarian = $this->userWithRole('bibliotecario');
        $reading = Reading::factory()
            ->forCopy(BookCopy::factory()->restricted()->create())
            ->create();

        $this->actingAs($librarian)
            ->patch("/readings/{$reading->id}/finalize", ['result' => Inspection::RESULT_BUENAS_CONDICIONES])
            ->assertForbidden();

        $this->assertTrue($reading->refresh()->isActive());
    }

    public function test_an_inspection_correction_is_registered(): void
    {
        $librarian = $this->userWithRole('bibliotecario');
        $reading = Reading::factory()->finalized()->create();
        $original = Inspection::factory()->withDamage()->create(['reading_id' => $reading->id]);

        $response = $this->actingAs($librarian)->patch("/inspections/{$original->id}/correct", [
            'result' => Inspection::RESULT_BUENAS_CONDICIONES,
            'observations' => 'El daño era superficial.',
        ]);

        $response->assertSessionHasNoErrors()->assertRedirect(route('readings.show', $reading));

        $this->assertDatabaseHas('inspections', [
            'reading_id' => $reading->id,
            'corrects_inspection_id' => $original->id,
            'result' => Inspection::RESULT_BUENAS_CONDICIONES,
        ]);
    }

    public function test_an_inspection_cannot_be_corrected_twice(): void
    {
        $librarian = $this->userWithRole('bibliotecario');
        $reading = Reading::factory()->finalized()->create();
        $original = Inspection::factory()->withDamage()->create(['reading_id' => $reading->id]);

        $this->actingAs($librarian)
            ->patch("/inspections/{$original->id}/correct", ['result' => Inspection::RESULT_BUENAS_CONDICIONES])
            ->assertRedirect();

        $this->actingAs($librarian)
            ->patch("/inspections/{$original->id}/correct", ['result' => Inspection::RESULT_BUENAS_CONDICIONES])
            ->assertSessionHasErrors('result');

        $this->assertSame(2, Inspection::count());
    }

    public function test_a_lector_cannot_correct_an_inspection(): void
    {
        $lector = $this->userWithRole('lector');
        $reading = Reading::factory()->finalized()->create();
        $original = Inspection::factory()->create(['reading_id' => $reading->id]);

        $this->actingAs($lector)
            ->patch("/inspections/{$original->id}/correct", ['result' => Inspection::RESULT_CON_DANOS])
            ->assertForbidden();

        $this->assertSame(1, Inspection::count());
    }
}
