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

        $this->superAdminRole = Role::create(['name' => 'director', 'description' => 'Acceso total']);
        $this->adminRole = Role::create(['name' => 'bibliotecario', 'description' => 'Gestión']);
        $this->lectorRole = Role::create(['name' => 'lector', 'description' => 'Consulta']);

        $this->seedPermissions();
    }

    private function seedPermissions(): void
    {
        $lector = [
            'consult_catalog', 'consult_availability', 'consult_institutional_info',
            'consult_own_status', 'read_in_room',
        ];

        $bibliotecario = array_merge($lector, [
            'manage_readings', 'manage_returns', 'manage_books',
            'manage_book_copies', 'manage_categories', 'register_donations',
        ]);

        $director = array_merge($bibliotecario, [
            'decide_donations', 'manage_users', 'manage_user_roles',
            'manage_role_permissions', 'manage_reports', 'consult_history',
            'manage_incidents_sanctions', 'manage_sanction_rules',
        ]);

        foreach ($director as $code) {
            Permission::firstOrCreate(['name' => $code], ['description' => $code]);
        }

        $this->superAdminRole->permissions()->sync(Permission::whereIn('name', $director)->pluck('id'));
        $this->adminRole->permissions()->sync(Permission::whereIn('name', $bibliotecario)->pluck('id'));
        $this->lectorRole->permissions()->sync(Permission::whereIn('name', $lector)->pluck('id'));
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
        $copy = BookCopy::factory()->create();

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

        $this->assertEquals(BookCopy::STATUS_ACTIVO, $copy->refresh()->operational_status);
    }

    public function test_store_rejects_duplicate_book_copy_in_details(): void
    {
        $user = User::factory()->create();
        $copy = BookCopy::factory()->create();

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
        $copy = BookCopy::factory()->create();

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
        $copy = BookCopy::factory()->create();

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
        $copy = BookCopy::factory()->create();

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
        $copy = BookCopy::factory()->lost()->create();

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

    public function test_process_return_devuelto_marca_completada_y_libera_copy(): void
    {
        $user = User::factory()->create();
        $copy = BookCopy::factory()->create();
        $transaction = Transaction::factory()->create([
            'user_id' => $user->id,
            'status' => Transaction::STATUS_ACTIVA,
            'return_date' => null,
        ]);
        $detail = TransactionDetail::factory()->create([
            'transaction_id' => $transaction->id,
            'book_copy_id' => $copy->id,
            'status' => TransactionDetail::STATUS_PRESTADO,
        ]);

        $response = $this->actingAs($this->userWithRole($this->superAdminRole))
            ->patch(route('transactions.return', $transaction), [
                'items' => [
                    ['detail_id' => $detail->id, 'status' => TransactionDetail::STATUS_DEVUELTO],
                ],
            ]);

        $response->assertRedirect(route('transactions.show', $transaction))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('transaction_details', [
            'id' => $detail->id,
            'status' => TransactionDetail::STATUS_DEVUELTO,
        ]);

        $this->assertNotNull($transaction->refresh()->return_date);
        $this->assertSame(Transaction::STATUS_COMPLETADA, $transaction->refresh()->status);
        $this->assertEquals(BookCopy::STATUS_ACTIVO, $copy->refresh()->operational_status);
    }

    public function test_process_return_parcial_mantiene_activa(): void
    {
        $user = User::factory()->create();
        $copyA = BookCopy::factory()->create();
        $copyB = BookCopy::factory()->create();
        $transaction = Transaction::factory()->create([
            'user_id' => $user->id,
            'status' => Transaction::STATUS_ACTIVA,
            'return_date' => null,
        ]);
        $detailA = TransactionDetail::factory()->create([
            'transaction_id' => $transaction->id,
            'book_copy_id' => $copyA->id,
            'status' => TransactionDetail::STATUS_PRESTADO,
        ]);
        TransactionDetail::factory()->create([
            'transaction_id' => $transaction->id,
            'book_copy_id' => $copyB->id,
            'status' => TransactionDetail::STATUS_PRESTADO,
        ]);

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->patch(route('transactions.return', $transaction), [
                'items' => [
                    ['detail_id' => $detailA->id, 'status' => TransactionDetail::STATUS_DEVUELTO],
                ],
            ])
            ->assertRedirect(route('transactions.show', $transaction));

        $this->assertNotNull($transaction->refresh()->return_date);
        $this->assertSame(Transaction::STATUS_ACTIVA, $transaction->refresh()->status);
        $this->assertEquals(BookCopy::STATUS_ACTIVO, $copyA->refresh()->operational_status);
        $this->assertEquals(BookCopy::STATUS_ACTIVO, $copyB->refresh()->operational_status);
        $this->assertDatabaseHas('transaction_details', [
            'transaction_id' => $transaction->id,
            'book_copy_id' => $copyB->id,
            'status' => TransactionDetail::STATUS_PRESTADO,
        ]);
    }

    public function test_process_return_perdido_inhabilita_copy(): void
    {
        $user = User::factory()->create();
        $copy = BookCopy::factory()->create();
        $transaction = Transaction::factory()->create([
            'user_id' => $user->id,
            'status' => Transaction::STATUS_VENCIDA,
        ]);
        $detail = TransactionDetail::factory()->create([
            'transaction_id' => $transaction->id,
            'book_copy_id' => $copy->id,
            'status' => TransactionDetail::STATUS_PRESTADO,
        ]);

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->patch(route('transactions.return', $transaction), [
                'items' => [
                    ['detail_id' => $detail->id, 'status' => TransactionDetail::STATUS_PERDIDO],
                ],
            ])
            ->assertRedirect(route('transactions.show', $transaction));

        $this->assertDatabaseHas('transaction_details', [
            'id' => $detail->id,
            'status' => TransactionDetail::STATUS_PERDIDO,
        ]);
        $this->assertEquals(BookCopy::STATUS_PERDIDO, $copy->refresh()->operational_status);
    }

    public function test_process_return_danado_inhabilita_copy(): void
    {
        $user = User::factory()->create();
        $copy = BookCopy::factory()->create();
        $transaction = Transaction::factory()->create([
            'user_id' => $user->id,
            'status' => Transaction::STATUS_ACTIVA,
        ]);
        $detail = TransactionDetail::factory()->create([
            'transaction_id' => $transaction->id,
            'book_copy_id' => $copy->id,
            'status' => TransactionDetail::STATUS_PRESTADO,
        ]);

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->patch(route('transactions.return', $transaction), [
                'items' => [
                    ['detail_id' => $detail->id, 'status' => TransactionDetail::STATUS_DANADO],
                ],
            ])
            ->assertRedirect(route('transactions.show', $transaction));

        $this->assertEquals(BookCopy::STATUS_DE_BAJA, $copy->refresh()->operational_status);
    }

    public function test_process_return_rechaza_si_completada_o_cancelada(): void
    {
        $completed = Transaction::factory()->create(['status' => Transaction::STATUS_COMPLETADA]);
        $detail = TransactionDetail::factory()->create([
            'transaction_id' => $completed->id,
            'status' => TransactionDetail::STATUS_PRESTADO,
        ]);

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->patch(route('transactions.return', $completed), [
                'items' => [
                    ['detail_id' => $detail->id, 'status' => TransactionDetail::STATUS_DEVUELTO],
                ],
            ])
            ->assertStatus(422);

        $cancelled = Transaction::factory()->create(['status' => Transaction::STATUS_CANCELADA]);
        $detail2 = TransactionDetail::factory()->create([
            'transaction_id' => $cancelled->id,
            'status' => TransactionDetail::STATUS_PRESTADO,
        ]);

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->patch(route('transactions.return', $cancelled), [
                'items' => [
                    ['detail_id' => $detail2->id, 'status' => TransactionDetail::STATUS_DEVUELTO],
                ],
            ])
            ->assertStatus(422);
    }

    public function test_lector_no_puede_procesar_return(): void
    {
        $transaction = Transaction::factory()->create(['status' => Transaction::STATUS_ACTIVA]);
        $detail = TransactionDetail::factory()->create([
            'transaction_id' => $transaction->id,
            'status' => TransactionDetail::STATUS_PRESTADO,
        ]);

        $this->actingAs($this->userWithRole($this->lectorRole))
            ->patch(route('transactions.return', $transaction), [
                'items' => [
                    ['detail_id' => $detail->id, 'status' => TransactionDetail::STATUS_DEVUELTO],
                ],
            ])
            ->assertForbidden();
    }

    public function test_cancel_activa_verifica_cancelada_y_libera_copias(): void
    {
        $copyA = BookCopy::factory()->create();
        $copyB = BookCopy::factory()->create();
        $user = User::factory()->create();
        $transaction = Transaction::factory()->create(['user_id' => $user->id, 'status' => Transaction::STATUS_ACTIVA]);
        $detailA = TransactionDetail::factory()->create(['transaction_id' => $transaction->id, 'book_copy_id' => $copyA->id, 'status' => TransactionDetail::STATUS_PRESTADO]);
        TransactionDetail::factory()->create(['transaction_id' => $transaction->id, 'book_copy_id' => $copyB->id, 'status' => TransactionDetail::STATUS_PRESTADO]);

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->patch(route('transactions.cancel', $transaction))
            ->assertRedirect(route('transactions.show', $transaction))
            ->assertSessionHas('success');

        $this->assertSame(Transaction::STATUS_CANCELADA, $transaction->refresh()->status);
        $this->assertEquals(BookCopy::STATUS_ACTIVO, $copyA->refresh()->operational_status);
        $this->assertEquals(BookCopy::STATUS_ACTIVO, $copyB->refresh()->operational_status);
        $this->assertDatabaseHas('transaction_details', ['id' => $detailA->id, 'status' => TransactionDetail::STATUS_PRESTADO]);
    }

    public function test_cancelled_transaction_releases_copy_for_new_transaction(): void
    {
        $user = User::factory()->create();
        $copy = BookCopy::factory()->create();
        $payload = [
            'type' => Transaction::TYPE_PRESTAMO,
            'user_id' => $user->id,
            'transaction_date' => now()->format('Y-m-d'),
            'reading_desk' => 'Mesa 1',
            'details' => [['book_copy_id' => $copy->id]],
        ];

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->post('/transactions', $payload)
            ->assertSessionHasNoErrors();

        $transaction = Transaction::firstOrFail();

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->patch(route('transactions.cancel', $transaction))
            ->assertRedirect(route('transactions.show', $transaction));

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->post('/transactions', $payload)
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('transactions', 2);
    }

    public function test_cancel_rechaza_si_ya_completada_o_cancelada(): void
    {
        $completed = Transaction::factory()->create(['status' => Transaction::STATUS_COMPLETADA]);
        TransactionDetail::factory()->create(['transaction_id' => $completed->id, 'status' => TransactionDetail::STATUS_PRESTADO]);

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->patch(route('transactions.cancel', $completed))
            ->assertStatus(422);

        $cancelled = Transaction::factory()->create(['status' => Transaction::STATUS_CANCELADA]);
        TransactionDetail::factory()->create(['transaction_id' => $cancelled->id, 'status' => TransactionDetail::STATUS_PRESTADO]);

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->patch(route('transactions.cancel', $cancelled))
            ->assertStatus(422);
    }

    public function test_destroy_soft_delete(): void
    {
        $transaction = Transaction::factory()->create(['status' => Transaction::STATUS_ACTIVA]);

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->delete(route('transactions.destroy', $transaction))
            ->assertRedirect(route('transactions.index'))
            ->assertSessionHas('success');

        $this->assertSoftDeleted('transactions', ['id' => $transaction->id]);
        $this->assertNull(Transaction::find($transaction->id));
        $this->assertNotNull(Transaction::withTrashed()->find($transaction->id));
    }

    public function test_proteccion_403_sin_permiso_delete(): void
    {
        $transaction = Transaction::factory()->create(['status' => Transaction::STATUS_ACTIVA]);

        $this->actingAs($this->userWithRole($this->lectorRole))
            ->delete(route('transactions.destroy', $transaction))
            ->assertForbidden();

        $this->assertDatabaseHas('transactions', ['id' => $transaction->id, 'deleted_at' => null]);

        $roleNoDelete = Role::create(['key' => 'no_delete', 'name' => 'NoDelete', 'description' => 'test', 'status' => true]);
        $perms = Permission::where('module', 'transactions')->where('action', '!=', 'delete')->pluck('id');
        $roleNoDelete->permissions()->sync($perms);
        $userNoDelete = User::factory()->create(['role_id' => $roleNoDelete->id]);

        $this->actingAs($userNoDelete)
            ->delete(route('transactions.destroy', $transaction))
            ->assertForbidden();

        $this->actingAs($this->userWithRole($this->lectorRole))
            ->patch(route('transactions.cancel', $transaction))
            ->assertForbidden();
    }

    public function test_index_filters_by_type(): void
    {
        Transaction::factory()->create(['type' => Transaction::TYPE_PRESTAMO, 'code' => 'TRX-Filter-Prestamo']);
        Transaction::factory()->create(['type' => Transaction::TYPE_DONACION, 'code' => 'TRX-Filter-Donacion']);

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->get('/transactions?type=prestamo')
            ->assertOk()
            ->assertSee('TRX-Filter-Prestamo')
            ->assertDontSee('TRX-Filter-Donacion');
    }

    public function test_index_filters_by_status(): void
    {
        Transaction::factory()->create(['status' => Transaction::STATUS_ACTIVA, 'code' => 'TRX-Status-Activa']);
        Transaction::factory()->create(['status' => Transaction::STATUS_COMPLETADA, 'code' => 'TRX-Status-Completada']);

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->get('/transactions?status=activa')
            ->assertOk()
            ->assertSee('TRX-Status-Activa')
            ->assertDontSee('TRX-Status-Completada');
    }

    public function test_index_filters_by_search_and_date_range(): void
    {
        $user = User::factory()->create(['name' => 'Usuario Buscable']);
        Transaction::factory()->create(['code' => 'TRX-Search-Unique', 'user_id' => $user->id, 'transaction_date' => '2026-09-10 10:00:00']);
        Transaction::factory()->create(['code' => 'TRX-Otra-Fecha', 'transaction_date' => '2026-01-01 10:00:00']);

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->get('/transactions?search=TRX-Search-Unique&date_from=2026-09-01&date_to=2026-09-30')
            ->assertOk()
            ->assertSee('TRX-Search-Unique')
            ->assertDontSee('TRX-Otra-Fecha')
            ->assertViewHas('metrics')
            ->assertViewHas('filters');
    }

    public function test_index_validates_filters(): void
    {
        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->get('/transactions?date_to=2026-09-10&date_from=2026-09-30')
            ->assertSessionHasErrors('date_to');

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->get('/transactions?type=invalido')
            ->assertSessionHasErrors('type');
    }

    public function test_index_exposes_metrics_and_filters(): void
    {
        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->get('/transactions')
            ->assertOk()
            ->assertViewHas('metrics')
            ->assertViewHas('filters');
    }

    public function test_generate_code_format_is_sequential(): void
    {
        $code = app(\App\Services\LoanService::class)->generateCode();

        $this->assertMatchesRegularExpression('/^TRX-\d{8}-\d{4}$/', $code);
    }

    public function test_dashboard_metrics_counts_active_and_completed(): void
    {
        \App\Models\Transaction::factory()->create(['status' => \App\Models\Transaction::STATUS_ACTIVA]);
        \App\Models\Transaction::factory()->create(['status' => \App\Models\Transaction::STATUS_COMPLETADA]);

        $metrics = app(\App\Services\LoanService::class)->dashboardMetrics();

        $this->assertGreaterThanOrEqual(1, $metrics['active_count']);
        $this->assertGreaterThanOrEqual(1, $metrics['completed_count']);
        $this->assertArrayHasKey('overdue_count', $metrics);
        $this->assertArrayHasKey('pending_copies_count', $metrics);
    }

}
