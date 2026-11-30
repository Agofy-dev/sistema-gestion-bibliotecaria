<?php

namespace Tests\Feature\PhysicalInventory;

use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Donation;
use App\Models\Role;
use App\Models\Reading;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookCopyControllerTest extends TestCase
{
    use RefreshDatabase;

    private function createUserWithRole(string $roleKey): User
    {
        $this->seed(RoleSeeder::class);
        $this->seed(PermissionSeeder::class);
        $this->seed(RolePermissionSeeder::class);

        return User::factory()->create([
            'rol_id' => Role::byKey($roleKey)->id,
        ]);
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/book-copies')->assertRedirect('/login');
    }

    public function test_lector_cannot_access_the_module(): void
    {
        $lector = $this->createUserWithRole('lector');

        $this->actingAs($lector)
            ->get('/book-copies')
            ->assertForbidden();

        $this->actingAs($lector)
            ->post('/book-copies', [
                'libro_id' => 1,
                'codigo_barras' => 'BC-9999',
                'estado_operativo' => BookCopy::STATUS_ACTIVO,
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('ejemplares', 0);
    }

    public function test_admin_can_view_the_copies_index(): void
    {
        BookCopy::factory()->count(3)->create();
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->get('/book-copies')
            ->assertOk()
            ->assertSee('Gestión de Ejemplares');
    }

    public function test_super_admin_can_create_a_copy(): void
    {
        $book = Book::factory()->create();
        $superAdmin = $this->createUserWithRole('super_admin');

        $response = $this->actingAs($superAdmin)
            ->post('/book-copies', [
                'libro_id' => $book->id,
                'codigo_barras' => 'BC-0001',
                'estado_operativo' => BookCopy::STATUS_ACTIVO,
                'es_restringido' => 1,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/book-copies')
            ->assertSessionHas('success', 'Ejemplar creado exitosamente.');

        $this->assertDatabaseHas('ejemplares', [
            'codigo_barras' => 'BC-0001',
            'estado_operativo' => BookCopy::STATUS_ACTIVO,
            'es_restringido' => true,
        ]);
    }

    public function test_bibliotecario_can_create_a_copy(): void
    {
        $book = Book::factory()->create();
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->post('/book-copies', [
                'libro_id' => $book->id,
                'codigo_barras' => 'BC-BIB-1',
                'estado_operativo' => BookCopy::STATUS_ACTIVO,
            ])
            ->assertRedirect('/book-copies')
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('ejemplares', ['codigo_barras' => 'BC-BIB-1']);
    }

    public function test_required_fields_are_required_on_creation(): void
    {
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->post('/book-copies', [])
            ->assertSessionHasErrors(['libro_id', 'codigo_barras', 'estado_operativo']);

        $this->assertDatabaseCount('ejemplares', 0);
    }

    public function test_operational_status_must_be_a_valid_value(): void
    {
        $book = Book::factory()->create();
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->post('/book-copies', [
                'libro_id' => $book->id,
                'codigo_barras' => 'BC-9999',
                'estado_operativo' => 'EXTRAVIADO',
            ])
            ->assertSessionHasErrors('estado_operativo');
    }

    public function test_barcode_must_be_unique(): void
    {
        BookCopy::factory()->create(['codigo_barras' => 'BC-0001']);
        $admin = $this->createUserWithRole('admin');
        $book = Book::factory()->create();

        $this->actingAs($admin)
            ->post('/book-copies', [
                'libro_id' => $book->id,
                'codigo_barras' => 'BC-0001',
                'estado_operativo' => BookCopy::STATUS_ACTIVO,
            ])
            ->assertSessionHasErrors('codigo_barras');
    }

    public function test_barcode_can_be_reused_after_soft_delete(): void
    {
        BookCopy::factory()->create(['codigo_barras' => 'BC-0002'])->delete();
        $admin = $this->createUserWithRole('admin');
        $book = Book::factory()->create();

        $this->actingAs($admin)
            ->post('/book-copies', [
                'libro_id' => $book->id,
                'codigo_barras' => 'BC-0002',
                'estado_operativo' => BookCopy::STATUS_ACTIVO,
            ])
            ->assertSessionHasNoErrors();
    }

    public function test_admin_can_update_a_copy(): void
    {
        $copy = BookCopy::factory()->create();
        $admin = $this->createUserWithRole('admin');

        $response = $this->actingAs($admin)
            ->put("/book-copies/{$copy->id}", [
                'libro_id' => $copy->libro_id,
                'codigo_barras' => $copy->codigo_barras,
                'estado_operativo' => BookCopy::STATUS_PERDIDO,
                'es_restringido' => 1,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/book-copies')
            ->assertSessionHas('success', 'Ejemplar actualizado correctamente.');

        $copy->refresh();

        $this->assertSame(BookCopy::STATUS_PERDIDO, $copy->estado_operativo);
        $this->assertTrue($copy->es_restringido);
    }

    public function test_admin_can_view_a_copy(): void
    {
        $copy = BookCopy::factory()->create(['codigo_barras' => 'BC-Visible']);
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->get("/book-copies/{$copy->id}")
            ->assertOk()
            ->assertSee('BC-Visible')
            ->assertSee(BookCopy::STATUS_ACTIVO);
    }

    public function test_show_returns_404_for_soft_deleted_copy(): void
    {
        $copy = BookCopy::factory()->create();
        $copy->delete();
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->get("/book-copies/{$copy->id}")
            ->assertNotFound();
    }

    public function test_index_supports_search_filter(): void
    {
        $bookA = Book::factory()->create(['titulo' => 'Libro Buscable']);
        $bookB = Book::factory()->create(['titulo' => 'Otro Libro']);
        BookCopy::factory()->create(['libro_id' => $bookA->id, 'codigo_barras' => 'BC-Search-1']);
        BookCopy::factory()->create(['libro_id' => $bookB->id, 'codigo_barras' => 'BC-Search-2']);
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->get('/book-copies?search=Buscable')
            ->assertOk()
            ->assertSee('BC-Search-1')
            ->assertDontSee('BC-Search-2');
    }

    public function test_index_filters_by_operational_status_and_restriction(): void
    {
        BookCopy::factory()->create(['codigo_barras' => 'BC-ACT', 'estado_operativo' => BookCopy::STATUS_ACTIVO]);
        BookCopy::factory()->create(['codigo_barras' => 'BC-LOST', 'estado_operativo' => BookCopy::STATUS_PERDIDO]);
        BookCopy::factory()->restricted()->create(['codigo_barras' => 'BC-RES', 'estado_operativo' => BookCopy::STATUS_ACTIVO]);
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->get('/book-copies?estado_operativo='.BookCopy::STATUS_PERDIDO)
            ->assertOk()
            ->assertSee('BC-LOST')
            ->assertDontSee('BC-ACT');

        $this->actingAs($admin)
            ->get('/book-copies?es_restringido=1')
            ->assertOk()
            ->assertSee('BC-RES')
            ->assertDontSee('BC-ACT');
    }

    public function test_index_paginates_fifteen_records_per_page(): void
    {
        BookCopy::factory()->count(16)->create();
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->get('/book-copies')
            ->assertOk()
            ->assertViewHas('copies', function ($paginator) {
                return $paginator->perPage() === 15 && $paginator->total() === 16;
            });
    }

    public function test_update_returns_422_when_copy_has_an_active_reading(): void
    {
        $copy = BookCopy::factory()->create();
        Reading::factory()->forCopy($copy)->create();
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->put("/book-copies/{$copy->id}", [
                'libro_id' => $copy->libro_id,
                'codigo_barras' => $copy->codigo_barras,
                'estado_operativo' => BookCopy::STATUS_ACTIVO,
            ])
            ->assertStatus(422);
    }

    public function test_destroy_returns_422_when_copy_has_an_active_reading(): void
    {
        $copy = BookCopy::factory()->create();
        Reading::factory()->forCopy($copy)->create();
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->delete("/book-copies/{$copy->id}")
            ->assertStatus(422);

        $this->assertDatabaseHas('ejemplares', ['id' => $copy->id, 'deleted_at' => null]);
    }

    public function test_update_allowed_when_the_reading_is_finalized(): void
    {
        $copy = BookCopy::factory()->create();
        Reading::factory()->forCopy($copy)->finalized()->create();
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->put("/book-copies/{$copy->id}", [
                'libro_id' => $copy->libro_id,
                'codigo_barras' => $copy->codigo_barras,
                'estado_operativo' => BookCopy::STATUS_DE_BAJA,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/book-copies');
    }

    public function test_admin_can_delete_a_copy_with_soft_delete(): void
    {
        $copy = BookCopy::factory()->create();
        $superAdmin = $this->createUserWithRole('super_admin');

        $response = $this->actingAs($superAdmin)
            ->delete("/book-copies/{$copy->id}");

        $response
            ->assertRedirect('/book-copies')
            ->assertSessionHas('success', 'Ejemplar eliminado correctamente.');

        $this->assertSoftDeleted($copy);
    }

    public function test_index_validates_search(): void
    {
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->get('/book-copies?search='.str_repeat('a', 256))
            ->assertSessionHasErrors('search');
    }

    public function test_copy_can_be_linked_to_an_accepted_bibliographic_donation(): void
    {
        $book = Book::factory()->create();
        $donation = Donation::factory()->accepted()->create();
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->post('/book-copies', [
                'libro_id' => $book->id,
                'donacion_id' => $donation->id,
                'codigo_barras' => 'DON-COPY-001',
                'estado_operativo' => BookCopy::STATUS_ACTIVO,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/book-copies');

        $this->assertDatabaseHas('ejemplares', [
            'codigo_barras' => 'DON-COPY-001',
            'donacion_id' => $donation->id,
        ]);
    }

    public function test_copy_cannot_link_a_non_bibliographic_donation(): void
    {
        $book = Book::factory()->create();
        $donation = Donation::factory()->accepted()->create([
            'tipo_donacion' => Donation::TYPE_ARTICULOS,
        ]);
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->post('/book-copies', [
                'libro_id' => $book->id,
                'donacion_id' => $donation->id,
                'codigo_barras' => 'DON-COPY-002',
                'estado_operativo' => BookCopy::STATUS_ACTIVO,
            ])
            ->assertSessionHasErrors('donacion_id');

        $this->assertDatabaseMissing('ejemplares', ['codigo_barras' => 'DON-COPY-002']);
    }

    public function test_copy_cannot_link_a_donation_that_is_not_accepted(): void
    {
        $book = Book::factory()->create();
        $received = Donation::factory()->create();
        $rejected = Donation::factory()->rejected()->create();
        $admin = $this->createUserWithRole('admin');

        foreach ([$received, $rejected] as $donation) {
            $this->actingAs($admin)
                ->post('/book-copies', [
                    'libro_id' => $book->id,
                    'donacion_id' => $donation->id,
                    'codigo_barras' => 'DON-COPY-'.$donation->id,
                    'estado_operativo' => BookCopy::STATUS_ACTIVO,
                ])
                ->assertSessionHasErrors('donacion_id');
        }

        $this->assertDatabaseCount('ejemplares', 0);
    }

    public function test_copy_cannot_link_an_unknown_donation(): void
    {
        $book = Book::factory()->create();
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->post('/book-copies', [
                'libro_id' => $book->id,
                'donacion_id' => 999999,
                'codigo_barras' => 'DON-COPY-003',
                'estado_operativo' => BookCopy::STATUS_ACTIVO,
            ])
            ->assertSessionHasErrors('donacion_id');
    }

    public function test_copy_can_update_and_remove_its_donation_link(): void
    {
        $book = Book::factory()->create();
        $donation = Donation::factory()->accepted()->create();
        $copy = BookCopy::factory()->create(['libro_id' => $book->id]);
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->put("/book-copies/{$copy->id}", [
                'libro_id' => $book->id,
                'donacion_id' => $donation->id,
                'codigo_barras' => $copy->codigo_barras,
                'estado_operativo' => BookCopy::STATUS_ACTIVO,
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame($donation->id, $copy->refresh()->donacion_id);

        $this->actingAs($admin)
            ->put("/book-copies/{$copy->id}", [
                'libro_id' => $book->id,
                'donacion_id' => null,
                'codigo_barras' => $copy->codigo_barras,
                'estado_operativo' => BookCopy::STATUS_ACTIVO,
            ])
            ->assertSessionHasNoErrors();

        $this->assertNull($copy->refresh()->donacion_id);
    }

    public function test_show_displays_the_donation_provenance(): void
    {
        $donation = Donation::factory()->accepted()->create([
            'descripcion' => 'Donación visible en ficha',
        ]);
        $copy = BookCopy::factory()->fromDonation($donation)->create();
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->get("/book-copies/{$copy->id}")
            ->assertOk()
            ->assertSee('Donación #'.$donation->id)
            ->assertSee($donation->donor->nombre);
    }
}
