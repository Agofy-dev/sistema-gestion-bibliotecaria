<?php

declare(strict_types=1);

namespace Tests\Unit\Models;

use App\Models\Transaction;
use App\Models\TransactionDetail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransactionTest extends TestCase
{
    use RefreshDatabase;

    public function test_type_and_status_constants(): void
    {
        $this->assertEquals('prestamo', Transaction::TYPE_PRESTAMO);
        $this->assertEquals('activa', Transaction::STATUS_ACTIVA);
        $this->assertEquals('completada', Transaction::STATUS_COMPLETADA);
        $this->assertEquals('cancelada', Transaction::STATUS_CANCELADA);
        $this->assertEquals('vencida', Transaction::STATUS_VENCIDA);
    }

    public function test_dates_cast_to_datetime(): void
    {
        $trx = Transaction::factory()->create();

        $this->assertInstanceOf(\Illuminate\Support\Carbon::class, $trx->transaction_date);
    }

    public function test_belongs_to_user_with_trashed(): void
    {
        $user = User::factory()->create();
        $trx = Transaction::factory()->create(['user_id' => $user->id]);
        $user->delete();

        $this->assertNotNull($trx->refresh()->user);
    }

    public function test_has_many_details(): void
    {
        $trx = Transaction::factory()->create();
        TransactionDetail::factory()->create(['transaction_id' => $trx->id]);

        $this->assertCount(1, $trx->details);
    }

    public function test_scope_by_type_filters(): void
    {
        Transaction::factory()->create(['type' => Transaction::TYPE_PRESTAMO, 'code' => 'TRX-T1']);
        Transaction::factory()->create(['type' => Transaction::TYPE_DONACION, 'code' => 'TRX-T2', 'donor_id' => \App\Models\Donor::factory()]);

        $this->assertEquals(1, Transaction::byType(Transaction::TYPE_DONACION)->count());
    }

    public function test_scope_by_status_filters(): void
    {
        Transaction::factory()->create(['status' => Transaction::STATUS_ACTIVA]);
        Transaction::factory()->create(['status' => Transaction::STATUS_COMPLETADA]);

        $this->assertEquals(1, Transaction::byStatus(Transaction::STATUS_COMPLETADA)->count());
    }

    public function test_scope_date_range_filters(): void
    {
        Transaction::factory()->create(['transaction_date' => '2026-09-10 10:00:00']);
        Transaction::factory()->create(['transaction_date' => '2026-01-01 10:00:00']);

        $this->assertEquals(1, Transaction::dateRange('2026-09-01', '2026-09-30')->count());
    }

    public function test_soft_deletes_transaction(): void
    {
        $trx = Transaction::factory()->create();
        $trx->delete();

        $this->assertSoftDeleted('transactions', ['id' => $trx->id]);
    }
}
