<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Models\BookCopy;
use App\Models\Fine;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use App\Models\User;
use App\Services\LoanService;
use App\Services\UserService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class LoanServiceTest extends TestCase
{
    use RefreshDatabase;

    private function service(): LoanService
    {
        return new LoanService(new UserService);
    }

    private function registerPayload(User $user, BookCopy $copy): array
    {
        return [
            'user_id' => $user->id,
            'type' => Transaction::TYPE_PRESTAMO,
            'transaction_date' => now()->toDateTimeString(),
            'details' => [['book_copy_id' => $copy->id]],
        ];
    }

    public function test_generate_code_matches_format(): void
    {
        $code = $this->service()->generateCode();

        $this->assertMatchesRegularExpression('/^TRX-\d{8}-\d{4}$/', $code);
    }

    public function test_generate_code_is_sequential(): void
    {
        $first = $this->service()->generateCode();
        Transaction::factory()->create(['code' => $first]);
        $second = $this->service()->generateCode();

        $this->assertNotEquals($first, $second);
    }

    public function test_filtered_query_filters_by_type_and_status(): void
    {
        Transaction::factory()->create(['type' => Transaction::TYPE_PRESTAMO, 'status' => Transaction::STATUS_ACTIVA]);
        Transaction::factory()->create(['type' => Transaction::TYPE_DONACION, 'status' => Transaction::STATUS_ACTIVA, 'donor_id' => \App\Models\Donor::factory()]);

        $this->assertEquals(1, $this->service()->filteredQuery(['type' => Transaction::TYPE_DONACION])->count());
        $this->assertEquals(0, $this->service()->filteredQuery(['status' => Transaction::STATUS_COMPLETADA])->count());
    }

    public function test_dashboard_metrics_has_expected_keys(): void
    {
        $metrics = $this->service()->dashboardMetrics();

        foreach (['active_count', 'overdue_count', 'completed_count', 'pending_copies_count'] as $key) {
            $this->assertArrayHasKey($key, $metrics);
        }
    }

    public function test_available_copies_excludes_on_loan(): void
    {
        $free = BookCopy::factory()->create();
        $onLoan = BookCopy::factory()->create();
        $lost = BookCopy::factory()->lost()->create();
        $transaction = Transaction::factory()->create(['status' => Transaction::STATUS_ACTIVA]);
        TransactionDetail::factory()->create([
            'transaction_id' => $transaction->id,
            'book_copy_id' => $onLoan->id,
            'status' => TransactionDetail::STATUS_PRESTADO,
        ]);

        $ids = $this->service()->availableCopies()->pluck('id');

        $this->assertTrue($ids->contains($free->id));
        $this->assertFalse($ids->contains($onLoan->id));
        $this->assertFalse($ids->contains($lost->id));
        $this->assertLessThanOrEqual(200, $ids->count());
    }

    public function test_register_transaction_marks_copies_on_loan(): void
    {
        $user = User::factory()->create();
        $copy = BookCopy::factory()->create();

        $trx = $this->service()->registerTransaction($this->registerPayload($user, $copy));

        $this->assertEquals(Transaction::STATUS_ACTIVA, $trx->status);
        $this->assertEquals(BookCopy::STATUS_ACTIVO, $copy->refresh()->operational_status);
        $this->assertDatabaseHas('transaction_details', ['transaction_id' => $trx->id, 'status' => TransactionDetail::STATUS_PRESTADO]);
    }

    public function test_process_return_devuelto_completes_transaction(): void
    {
        $user = User::factory()->create();
        $copy = BookCopy::factory()->create();
        $trx = $this->service()->registerTransaction($this->registerPayload($user, $copy));
        $detail = $trx->details()->first();

        $this->service()->processReturn($trx, ['items' => [['detail_id' => $detail->id, 'status' => TransactionDetail::STATUS_DEVUELTO]]]);

        $this->assertEquals(Transaction::STATUS_COMPLETADA, $trx->refresh()->status);
        $this->assertEquals(BookCopy::STATUS_ACTIVO, $copy->refresh()->operational_status);
    }

    public function test_process_return_danado_disables_copy(): void
    {
        $user = User::factory()->create();
        $copy = BookCopy::factory()->create();
        $trx = $this->service()->registerTransaction($this->registerPayload($user, $copy));
        $detail = $trx->details()->first();

        $this->service()->processReturn($trx, ['items' => [['detail_id' => $detail->id, 'status' => TransactionDetail::STATUS_DANADO]]]);

        $this->assertEquals(BookCopy::STATUS_DE_BAJA, $copy->refresh()->operational_status);
    }

    public function test_process_return_twice_aborts_422(): void
    {
        $user = User::factory()->create();
        $copy = BookCopy::factory()->create();
        $trx = $this->service()->registerTransaction($this->registerPayload($user, $copy));
        $detail = $trx->details()->first();
        $this->service()->processReturn($trx, ['items' => [['detail_id' => $detail->id, 'status' => TransactionDetail::STATUS_DEVUELTO]]]);

        $this->expectException(HttpException::class);
        $this->service()->processReturn($trx->refresh(), ['items' => [['detail_id' => $detail->id, 'status' => TransactionDetail::STATUS_DEVUELTO]]]);
    }

    public function test_cancel_transaction_restores_copies(): void
    {
        $user = User::factory()->create();
        $copy = BookCopy::factory()->create();
        $trx = $this->service()->registerTransaction($this->registerPayload($user, $copy));

        $this->service()->cancelTransaction($trx);

        $this->assertEquals(Transaction::STATUS_CANCELADA, $trx->refresh()->status);
        $this->assertEquals(BookCopy::STATUS_ACTIVO, $copy->refresh()->operational_status);
    }

    public function test_cancel_completed_aborts_422(): void
    {
        $trx = Transaction::factory()->create(['status' => Transaction::STATUS_COMPLETADA]);

        $this->expectException(HttpException::class);
        $this->service()->cancelTransaction($trx);
    }

    public function test_create_fine_monetaria_without_suspension(): void
    {
        $user = User::factory()->create();

        $fine = $this->service()->createFine([
            'user_id' => $user->id,
            'tipo' => Fine::TYPE_MONETARY,
            'monto' => 50,
            'motivo' => 'Multa unitaria',
            'status' => Fine::STATUS_PENDING,
            'created_by' => $user->id,
        ]);

        $this->assertEquals(Fine::STATUS_PENDING, $fine->status);
        $this->assertNull($user->refresh()->suspended_until);
    }

    public function test_pay_then_waive_aborts_422(): void
    {
        $user = User::factory()->create();
        $fine = Fine::factory()->activa()->monetaria()->forUser($user)->create(['created_by' => $user->id]);

        $this->service()->payFine($fine);
        $this->assertEquals(Fine::STATUS_PAID, $fine->refresh()->status);

        $this->expectException(HttpException::class);
        $this->service()->waiveFine($fine->refresh());
    }

    public function test_update_fine_transfers_suspension_between_users(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();
        $fine = $this->service()->createFine([
            'user_id' => $userA->id,
            'tipo' => Fine::TYPE_TEMPORARY_SUSPENSION,
            'dias_suspension' => 10,
            'motivo' => 'Temporal',
            'status' => Fine::STATUS_ACTIVE,
            'created_by' => $userA->id,
        ]);

        $this->assertNotNull($userA->refresh()->suspended_until);

        $fine = Fine::find($fine->id);
        $this->service()->updateFine($fine, [
            'user_id' => $userB->id,
            'tipo' => Fine::TYPE_TEMPORARY_SUSPENSION,
            'dias_suspension' => 10,
            'status' => Fine::STATUS_ACTIVE,
        ]);

        $this->assertNull($userA->refresh()->suspended_until);
        $this->assertNotNull($userB->refresh()->suspended_until);
    }
}
