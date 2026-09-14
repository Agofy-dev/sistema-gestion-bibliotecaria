<?php

namespace Tests\Feature\Circulation;

use App\Models\BookCopy;
use App\Models\Donor;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransactionControllerTest extends TestCase
{
    use RefreshDatabase;

    protected Role $superAdminRole;

    protected Role $adminRole;

    protected Role $lectorRole;

    protected function setUp(): void
    {
        parent::setUp();

        $this->superAdminRole = Role::create(['key' => 'super_admin', 'name' => 'SuperAdmin (Director)', 'description' => 'Acceso total', 'status' => true]);
        $this->adminRole = Role::create(['key' => 'admin', 'name' => 'Admin (Bibliotecario)', 'description' => 'Gestión', 'status' => true]);
        $this->lectorRole = Role::create(['key' => 'lector', 'name' => 'Lector (Usuario Normal)', 'description' => 'Consulta', 'status' => true]);

        $this->seedPermissions();
    }

    private function seedPermissions(): void
    {
        $modules = ['users', 'book_cases', 'donors', 'transactions'];
        $actions = ['create', 'read', 'update', 'delete'];
        $allPermissions = [];

        foreach ($modules as $module) {
            foreach ($actions as $action) {
                $perm = Permission::create(['name' => "{$module}.{$action}", 'module' => $module, 'action' => $action]);
                $allPermissions[] = $perm->id;
            }
        }

        $this->superAdminRole->permissions()->sync($allPermissions);
        $this->adminRole->permissions()->sync($allPermissions);

        $lectorPerms = Permission::where('module', 'users')->where('action', 'read')->pluck('id');
        $this->lectorRole->permissions()->sync($lectorPerms);
    }

    private function userWithRole(Role $role): User
    {
        return User::factory()->create(['role_id' => $role->id]);
    }

    public function test_create_requires_authentication(): void
    {
        $this->get('/transactions/create')->assertRedirect('/login');
    }

    public function test_lector_cannot_access_create(): void
    {
        $this->actingAs($this->userWithRole($this->lectorRole))
            ->get('/transactions/create')
            ->assertForbidden();
    }

    public function test_user_with_permission_can_view_create(): void
    {
        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->get('/transactions/create')
            ->assertOk()
            ->assertSee('Registrar Transacción');
    }

    public function test_store_creates_transaction_atomically_and_mutates_book_copy(): void
    {
        $user = User::factory()->create();
        $copy = BookCopy::factory()->create(['status' => true, 'disable' => false]);

        $payload = [
            'type' => Transaction::TYPE_PRESTAMO,
            'user_id' => $user->id,
            'transaction_date' => now()->format('Y-m-d'),
            'due_date' => now()->addDays(7)->format('Y-m-d'),
            'reading_desk' => 'Mesa 1',
            'details' => [
                ['book_copy_id' => $copy->id],
            ],
        ];

        $response = $this->actingAs($this->userWithRole($this->superAdminRole))
            ->post('/transactions', $payload);

        $transaction = Transaction::firstOrFail();

        $response->assertRedirect(route('transactions.show', $transaction))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('transactions', [
            'id' => $transaction->id,
            'type' => Transaction::TYPE_PRESTAMO,
            'status' => Transaction::STATUS_ACTIVA,
        ]);

        $this->assertTrue($transaction->code !== null && str_starts_with($transaction->code, 'TRX-'));

        $this->assertDatabaseHas('transaction_details', [
            'transaction_id' => $transaction->id,
            'book_copy_id' => $copy->id,
            'status' => TransactionDetail::STATUS_PRESTADO,
        ]);

        $this->assertFalse($copy->refresh()->status);
    }

    public function test_store_rejects_duplicate_book_copy_in_details(): void
    {
        $user = User::factory()->create();
        $copy = BookCopy::factory()->create(['status' => true, 'disable' => false]);

        $payload = [
            'type' => Transaction::TYPE_RESERVA,
            'user_id' => $user->id,
            'transaction_date' => now()->format('Y-m-d'),
            'details' => [
                ['book_copy_id' => $copy->id],
                ['book_copy_id' => $copy->id],
            ],
        ];

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->post('/transactions', $payload)
            ->assertSessionHasErrors('details.1.book_copy_id');

        $this->assertDatabaseCount('transactions', 0);
        $this->assertDatabaseCount('transaction_details', 0);
    }

    public function test_validation_fails_without_required_fields(): void
    {
        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->post('/transactions', [])
            ->assertSessionHasErrors(['type', 'user_id', 'transaction_date', 'details']);

        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_reading_desk_required_when_prestamo(): void
    {
        $user = User::factory()->create();
        $copy = BookCopy::factory()->create(['status' => true, 'disable' => false]);

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->post('/transactions', [
                'type' => Transaction::TYPE_PRESTAMO,
                'user_id' => $user->id,
                'transaction_date' => now()->format('Y-m-d'),
                'details' => [
                    ['book_copy_id' => $copy->id],
                ],
            ])
            ->assertSessionHasErrors('reading_desk');

        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_donor_required_when_donacion(): void
    {
        $user = User::factory()->create();
        $copy = BookCopy::factory()->create(['status' => true, 'disable' => false]);

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->post('/transactions', [
                'type' => Transaction::TYPE_DONACION,
                'user_id' => $user->id,
                'transaction_date' => now()->format('Y-m-d'),
                'details' => [
                    ['book_copy_id' => $copy->id],
                ],
            ])
            ->assertSessionHasErrors('donor_id');

        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_due_date_must_be_after_transaction_date(): void
    {
        $user = User::factory()->create();
        $copy = BookCopy::factory()->create(['status' => true, 'disable' => false]);

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->post('/transactions', [
                'type' => Transaction::TYPE_PRESTAMO,
                'user_id' => $user->id,
                'transaction_date' => now()->format('Y-m-d'),
                'due_date' => now()->subDay()->format('Y-m-d'),
                'reading_desk' => 'Mesa 1',
                'details' => [
                    ['book_copy_id' => $copy->id],
                ],
            ])
            ->assertSessionHasErrors('due_date');

        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_unavailable_book_copy_is_rejected(): void
    {
        $user = User::factory()->create();
        $copy = BookCopy::factory()->create(['status' => false, 'disable' => false]);

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->post('/transactions', [
                'type' => Transaction::TYPE_PRESTAMO,
                'user_id' => $user->id,
                'transaction_date' => now()->format('Y-m-d'),
                'reading_desk' => 'Mesa 1',
                'details' => [
                    ['book_copy_id' => $copy->id],
                ],
            ])
            ->assertSessionHasErrors('details.0.book_copy_id');

        $this->assertDatabaseCount('transactions', 0);
    }
}
