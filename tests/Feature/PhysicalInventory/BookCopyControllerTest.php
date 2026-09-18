<?php

namespace Tests\Feature\PhysicalInventory;

use App\Models\Book;
use App\Models\BookCase;
use App\Models\BookCopy;
use App\Models\Role;
use App\Models\Transaction;
use App\Models\TransactionDetail;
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
            'role_id' => Role::where('key', $roleKey)->first()->id,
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
                'book_id' => 1,
                'book_case_id' => 1,
                'cota' => 'Cota',
                'barcode' => 'BC-9999',
                'shelf_level' => 'N1',
                'condition' => 'nuevo',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('book_copies', 0);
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
        $case = BookCase::factory()->create();
        $superAdmin = $this->createUserWithRole('super_admin');

        $response = $this->actingAs($superAdmin)
            ->post('/book-copies', [
                'book_id' => $book->id,
                'book_case_id' => $case->id,
                'cota' => 'R 123.45',
                'barcode' => 'BC-0001',
                'shelf_level' => 'N1',
                'condition' => 'nuevo',
                'status' => 1,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/book-copies')
            ->assertSessionHas('success', 'Ejemplar creado exitosamente.');

        $this->assertDatabaseHas('book_copies', [
            'barcode' => 'BC-0001',
            'cota' => 'R 123.45',
            'status' => true,
        ]);
    }

    public function test_required_fields_are_required_on_creation(): void
    {
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->post('/book-copies', [])
            ->assertSessionHasErrors(['book_id', 'book_case_id', 'cota', 'barcode', 'shelf_level', 'condition']);

        $this->assertDatabaseCount('book_copies', 0);
    }

    public function test_barcode_must_be_unique(): void
    {
        BookCopy::factory()->create(['barcode' => 'BC-0001']);
        $admin = $this->createUserWithRole('admin');
        $book = Book::factory()->create();
        $case = BookCase::factory()->create();

        $this->actingAs($admin)
            ->post('/book-copies', [
                'book_id' => $book->id,
                'book_case_id' => $case->id,
                'cota' => 'R 999',
                'barcode' => 'BC-0001',
                'shelf_level' => 'N1',
                'condition' => 'nuevo',
            ])
            ->assertSessionHasErrors('barcode');
    }

    public function test_barcode_can_be_reused_after_soft_delete(): void
    {
        BookCopy::factory()->create(['barcode' => 'BC-0002'])->delete();
        $admin = $this->createUserWithRole('admin');
        $book = Book::factory()->create();
        $case = BookCase::factory()->create();

        $this->actingAs($admin)
            ->post('/book-copies', [
                'book_id' => $book->id,
                'book_case_id' => $case->id,
                'cota' => 'R 999',
                'barcode' => 'BC-0002',
                'shelf_level' => 'N1',
                'condition' => 'nuevo',
            ])
            ->assertSessionHasNoErrors();
    }

    public function test_admin_can_update_a_copy(): void
    {
        $copy = BookCopy::factory()->create();
        $admin = $this->createUserWithRole('admin');

        $response = $this->actingAs($admin)
            ->put("/book-copies/{$copy->id}", [
                'book_id' => $copy->book_id,
                'book_case_id' => $copy->book_case_id,
                'cota' => 'R Actualizada',
                'barcode' => $copy->barcode,
                'shelf_level' => $copy->shelf_level,
                'condition' => 'bueno',
                'status' => 0,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/book-copies')
            ->assertSessionHas('success', 'Ejemplar actualizado correctamente.');

        $this->assertSame('R Actualizada', $copy->refresh()->cota);
        $this->assertSame('bueno', $copy->refresh()->condition);
    }

    public function test_admin_can_view_a_copy(): void
    {
        $copy = BookCopy::factory()->create(['barcode' => 'BC-Visible']);
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->get("/book-copies/{$copy->id}")
            ->assertOk()
            ->assertSee('BC-Visible')
            ->assertSee($copy->cota);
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
        BookCopy::factory()->create(['book_id' => $bookA->id, 'cota' => 'R Unique Cota', 'barcode' => 'BC-Search-1']);
        BookCopy::factory()->create(['book_id' => $bookB->id, 'cota' => 'R Otra Cota', 'barcode' => 'BC-Search-2']);
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->get('/book-copies?search=Unique')
            ->assertOk()
            ->assertSee('BC-Search-1')
            ->assertDontSee('BC-Search-2');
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

    public function test_update_returns_422_when_copy_on_active_loan(): void
    {
        $copy = BookCopy::factory()->create();
        $transaction = Transaction::factory()->create(['status' => Transaction::STATUS_ACTIVA]);
        TransactionDetail::factory()->create([
            'transaction_id' => $transaction->id,
            'book_copy_id' => $copy->id,
            'status' => TransactionDetail::STATUS_PRESTADO,
        ]);
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->put("/book-copies/{$copy->id}", [
                'book_id' => $copy->book_id,
                'book_case_id' => $copy->book_case_id,
                'cota' => $copy->cota,
                'barcode' => $copy->barcode,
                'shelf_level' => $copy->shelf_level,
                'condition' => 'bueno',
                'status' => 1,
            ])
            ->assertStatus(422);
    }

    public function test_destroy_returns_422_when_copy_on_active_loan(): void
    {
        $copy = BookCopy::factory()->create();
        $transaction = Transaction::factory()->create(['status' => Transaction::STATUS_VENCIDA]);
        TransactionDetail::factory()->create([
            'transaction_id' => $transaction->id,
            'book_copy_id' => $copy->id,
            'status' => TransactionDetail::STATUS_PRESTADO,
        ]);
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->delete("/book-copies/{$copy->id}")
            ->assertStatus(422);

        $this->assertDatabaseHas('book_copies', ['id' => $copy->id, 'deleted_at' => null]);
    }

    public function test_update_allowed_when_transaction_completed(): void
    {
        $copy = BookCopy::factory()->create();
        $transaction = Transaction::factory()->create(['status' => Transaction::STATUS_COMPLETADA]);
        TransactionDetail::factory()->create([
            'transaction_id' => $transaction->id,
            'book_copy_id' => $copy->id,
            'status' => TransactionDetail::STATUS_PRESTADO,
        ]);
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->put("/book-copies/{$copy->id}", [
                'book_id' => $copy->book_id,
                'book_case_id' => $copy->book_case_id,
                'cota' => $copy->cota,
                'barcode' => $copy->barcode,
                'shelf_level' => $copy->shelf_level,
                'condition' => 'bueno',
                'status' => 1,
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
}
