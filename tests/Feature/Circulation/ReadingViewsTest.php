<?php

declare(strict_types=1);

namespace Tests\Feature\Circulation;

use App\Models\Book;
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

class ReadingViewsTest extends TestCase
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

    public function test_the_index_lists_readings_and_replaces_transactions_in_the_sidebar(): void
    {
        $librarian = $this->userWithRole('bibliotecario');
        $reading = Reading::factory()->create();

        $response = $this->actingAs($librarian)->get('/readings');

        $response
            ->assertOk()
            ->assertSee('Lecturas en sala')
            ->assertSee($reading->reader->full_name)
            ->assertSee($reading->bookCopy->barcode)
            ->assertSee('Lecturas')
            ->assertDontSee('Transacciones')
            ->assertSee('Registrar lectura');
    }

    public function test_the_index_filters_by_state_and_reader(): void
    {
        $librarian = $this->userWithRole('bibliotecario');
        $active = Reading::factory()->create();
        $finalized = Reading::factory()->finalized()->create();

        $this->actingAs($librarian)
            ->get('/readings?state=activa')
            ->assertOk()
            ->assertSee($active->reader->identification_number)
            ->assertDontSee($finalized->reader->identification_number);

        $this->actingAs($librarian)
            ->get('/readings?reader='.urlencode($finalized->reader->identification_number))
            ->assertOk()
            ->assertSee($finalized->reader->identification_number);
    }

    public function test_the_create_form_searches_readers_and_available_copies(): void
    {
        $librarian = $this->userWithRole('bibliotecario');
        $reader = $this->userWithRole('lector');
        $copy = BookCopy::factory()->create([
            'book_id' => Book::factory()->create(['title' => 'Obra buscable'])->id,
        ]);

        $response = $this->actingAs($librarian)
            ->get('/readings/create?'.http_build_query([
                'reader_search' => $reader->identification_number,
                'copy_search' => 'Obra buscable',
            ]));

        $response
            ->assertOk()
            ->assertSee('Registrar lectura')
            ->assertSee($reader->identification_number)
            ->assertSee($copy->barcode)
            ->assertSee('solo pueden ser registrados por el Director');
    }

    public function test_the_create_form_hides_copies_with_an_active_reading(): void
    {
        $librarian = $this->userWithRole('bibliotecario');
        $busy = BookCopy::factory()->create(['barcode' => 'BC-OCUPADO']);
        Reading::factory()->forCopy($busy)->create();
        BookCopy::factory()->create(['barcode' => 'BC-LIBRE']);

        $this->actingAs($librarian)
            ->get('/readings/create')
            ->assertOk()
            ->assertSee('BC-LIBRE')
            ->assertDontSee('BC-OCUPADO');
    }

    public function test_the_show_page_offers_the_finalization_form_for_an_active_reading(): void
    {
        $librarian = $this->userWithRole('bibliotecario');
        $reading = Reading::factory()->create();

        $this->actingAs($librarian)
            ->get("/readings/{$reading->id}")
            ->assertOk()
            ->assertSee('Detalle de la lectura')
            ->assertSee($reading->reader->full_name)
            ->assertSee('Finalizar con inspección')
            ->assertSee('Sin inspecciones registradas');
    }

    public function test_the_show_page_renders_the_timeline_and_correction_form(): void
    {
        $librarian = $this->userWithRole('bibliotecario');
        $reading = Reading::factory()->finalized()->create();
        Inspection::factory()->withDamage()->create([
            'reading_id' => $reading->id,
            'observations' => 'Desgaste en el lomo.',
        ]);

        $this->actingAs($librarian)
            ->get("/readings/{$reading->id}")
            ->assertOk()
            ->assertSee('Desgaste en el lomo.')
            ->assertSee('Con daños')
            ->assertSee('Original')
            ->assertSee('Válida')
            ->assertSee('Registrar corrección')
            ->assertDontSee('Finalizar con inspección');
    }

    public function test_a_corrected_inspection_is_shown_without_a_new_correction_form(): void
    {
        $librarian = $this->userWithRole('bibliotecario');
        $reading = Reading::factory()->finalized()->create();
        $original = Inspection::factory()->withDamage()->create(['reading_id' => $reading->id]);
        Inspection::factory()->correcting($original)->create([
            'result' => Inspection::RESULT_BUENAS_CONDICIONES,
            'observations' => 'El daño era superficial.',
        ]);

        $this->actingAs($librarian)
            ->get("/readings/{$reading->id}")
            ->assertOk()
            ->assertSee('Corrección de #'.$original->id)
            ->assertSee('El daño era superficial.')
            ->assertDontSee('Registrar corrección');
    }

    public function test_a_restricted_reading_hides_the_inspection_forms_from_a_librarian(): void
    {
        $librarian = $this->userWithRole('bibliotecario');
        $reading = Reading::factory()
            ->forCopy(BookCopy::factory()->restricted()->create())
            ->create();

        $this->actingAs($librarian)
            ->get("/readings/{$reading->id}")
            ->assertOk()
            ->assertSee('solo el Director')
            ->assertDontSee('Finalizar con inspección');
    }

    public function test_a_lector_cannot_view_the_reading_screens(): void
    {
        $lector = $this->userWithRole('lector');
        $reading = Reading::factory()->create();

        $this->actingAs($lector)->get("/readings/{$reading->id}")->assertForbidden();
    }
}
