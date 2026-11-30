<?php

declare(strict_types=1);

namespace Tests\Feature\Console;

use App\Models\BookCopy;
use App\Models\Inspection;
use App\Models\Reading;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MigrateLegacyReadingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_migrates_returned_and_damaged_details_with_inspections(): void
    {
        $user = User::factory()->create();
        $returned = BookCopy::factory()->create();
        $damaged = BookCopy::factory()->create();

        $transaction = Transaction::factory()->create([
            'user_id' => $user->id,
            'type' => Transaction::TYPE_PRESTAMO,
            'status' => Transaction::STATUS_COMPLETADA,
            'transaction_date' => '2026-11-01 10:00:00',
            'return_date' => '2026-11-01 12:00:00',
        ]);

        TransactionDetail::factory()->create([
            'transaction_id' => $transaction->id,
            'book_copy_id' => $returned->id,
            'status' => TransactionDetail::STATUS_DEVUELTO,
        ]);
        TransactionDetail::factory()->create([
            'transaction_id' => $transaction->id,
            'book_copy_id' => $damaged->id,
            'status' => TransactionDetail::STATUS_DANADO,
        ]);

        $this->artisan('readings:migrate-legacy')->assertSuccessful();

        $this->assertSame(2, Reading::count());
        $this->assertSame(0, Reading::active()->count());

        $returnedReading = Reading::where('book_copy_id', $returned->id)->firstOrFail();
        $damagedReading = Reading::where('book_copy_id', $damaged->id)->firstOrFail();

        foreach ([$returnedReading, $damagedReading] as $reading) {
            $this->assertSame($user->id, $reading->reader_user_id);
            $this->assertSame($user->id, $reading->registered_by_user_id);
            $this->assertSame('2026-11-01 10:00:00', $reading->started_at->format('Y-m-d H:i:s'));
            $this->assertSame('2026-11-01 12:00:00', $reading->finalized_at->format('Y-m-d H:i:s'));
        }

        $this->assertSame(
            Inspection::RESULT_BUENAS_CONDICIONES,
            $returnedReading->inspections()->firstOrFail()->result
        );
        $this->assertSame(
            Inspection::RESULT_CON_DANOS,
            $damagedReading->inspections()->firstOrFail()->result
        );
        $this->assertSame(2, Inspection::count());
    }

    public function test_a_lost_detail_marks_the_copy_as_lost(): void
    {
        $user = User::factory()->create();
        $copy = BookCopy::factory()->create();

        $transaction = Transaction::factory()->create([
            'user_id' => $user->id,
            'type' => Transaction::TYPE_PRESTAMO,
            'status' => Transaction::STATUS_COMPLETADA,
            'transaction_date' => '2026-11-02 09:00:00',
            'return_date' => '2026-11-02 11:00:00',
        ]);

        TransactionDetail::factory()->create([
            'transaction_id' => $transaction->id,
            'book_copy_id' => $copy->id,
            'status' => TransactionDetail::STATUS_PERDIDO,
        ]);

        $this->artisan('readings:migrate-legacy')->assertSuccessful();

        $this->assertSame(BookCopy::STATUS_PERDIDO, $copy->refresh()->operational_status);
        $this->assertSame(
            Inspection::RESULT_CON_DANOS,
            Reading::firstOrFail()->inspections()->firstOrFail()->result
        );
    }

    public function test_an_open_transaction_keeps_only_the_first_active_reading(): void
    {
        $user = User::factory()->create();
        $first = BookCopy::factory()->create();
        $second = BookCopy::factory()->create();

        $transaction = Transaction::factory()->create([
            'user_id' => $user->id,
            'type' => Transaction::TYPE_PRESTAMO,
            'status' => Transaction::STATUS_ACTIVA,
            'transaction_date' => '2026-11-03 08:00:00',
            'return_date' => null,
        ]);

        TransactionDetail::factory()->create([
            'transaction_id' => $transaction->id,
            'book_copy_id' => $first->id,
            'status' => TransactionDetail::STATUS_PRESTADO,
        ]);
        TransactionDetail::factory()->create([
            'transaction_id' => $transaction->id,
            'book_copy_id' => $second->id,
            'status' => TransactionDetail::STATUS_PRESTADO,
        ]);

        $this->artisan('readings:migrate-legacy')->assertSuccessful();

        $this->assertSame(2, Reading::count());
        $this->assertSame(1, Reading::active()->count());
        $this->assertSame($first->id, Reading::active()->firstOrFail()->book_copy_id);
        $this->assertSame(1, Inspection::count());
        $this->assertStringContainsString(
            'Cierre administrativo',
            Inspection::firstOrFail()->observations
        );
    }

    public function test_it_is_idempotent(): void
    {
        $user = User::factory()->create();
        $copy = BookCopy::factory()->create();

        $transaction = Transaction::factory()->create([
            'user_id' => $user->id,
            'type' => Transaction::TYPE_PRESTAMO,
            'status' => Transaction::STATUS_COMPLETADA,
            'transaction_date' => '2026-11-04 10:00:00',
            'return_date' => '2026-11-04 11:00:00',
        ]);

        TransactionDetail::factory()->create([
            'transaction_id' => $transaction->id,
            'book_copy_id' => $copy->id,
            'status' => TransactionDetail::STATUS_DEVUELTO,
        ]);

        $this->artisan('readings:migrate-legacy')->assertSuccessful();
        $this->artisan('readings:migrate-legacy')->assertSuccessful();

        $this->assertSame(1, Reading::count());
        $this->assertSame(1, Inspection::count());
    }

    public function test_dry_run_does_not_write(): void
    {
        $user = User::factory()->create();
        $copy = BookCopy::factory()->create();

        $transaction = Transaction::factory()->create([
            'user_id' => $user->id,
            'type' => Transaction::TYPE_PRESTAMO,
            'status' => Transaction::STATUS_COMPLETADA,
            'transaction_date' => '2026-11-05 10:00:00',
            'return_date' => '2026-11-05 11:00:00',
        ]);

        TransactionDetail::factory()->create([
            'transaction_id' => $transaction->id,
            'book_copy_id' => $copy->id,
            'status' => TransactionDetail::STATUS_DEVUELTO,
        ]);

        $this->artisan('readings:migrate-legacy', ['--dry-run' => true])->assertSuccessful();

        $this->assertSame(0, Reading::count());
        $this->assertSame(0, Inspection::count());
    }

    public function test_non_lending_transactions_are_reported_as_unmapped(): void
    {
        $user = User::factory()->create();
        $copy = BookCopy::factory()->create();

        $transaction = Transaction::factory()->create([
            'user_id' => $user->id,
            'type' => Transaction::TYPE_DONACION,
            'status' => Transaction::STATUS_COMPLETADA,
        ]);

        TransactionDetail::factory()->create([
            'transaction_id' => $transaction->id,
            'book_copy_id' => $copy->id,
            'status' => TransactionDetail::STATUS_DEVUELTO,
        ]);

        $report = sys_get_temp_dir().'/f4-unmapped-'.uniqid().'.csv';

        $this->artisan('readings:migrate-legacy', ['--report' => $report])->assertSuccessful();

        $this->assertSame(0, Reading::count());
        $this->assertFileExists($report);
        $contents = (string) file_get_contents($report);
        $this->assertStringContainsString((string) $transaction->id, $contents);
        $this->assertStringContainsString('Transacción distinta de préstamo', $contents);

        @unlink($report);
    }

    public function test_unknown_detail_statuses_are_reported_and_skipped(): void
    {
        $user = User::factory()->create();
        $copy = BookCopy::factory()->create();

        $transaction = Transaction::factory()->create([
            'user_id' => $user->id,
            'type' => Transaction::TYPE_PRESTAMO,
            'status' => Transaction::STATUS_COMPLETADA,
            'transaction_date' => '2026-11-06 10:00:00',
            'return_date' => '2026-11-06 11:00:00',
        ]);

        TransactionDetail::factory()->create([
            'transaction_id' => $transaction->id,
            'book_copy_id' => $copy->id,
            'status' => 'extraviado',
        ]);

        $report = sys_get_temp_dir().'/f4-unmapped-'.uniqid().'.csv';

        $this->artisan('readings:migrate-legacy', ['--report' => $report])->assertSuccessful();

        $this->assertSame(0, Reading::count());
        $this->assertStringContainsString('Estado de detalle desconocido', (string) file_get_contents($report));

        @unlink($report);
    }

    public function test_an_existing_active_reading_forces_the_legacy_one_to_close(): void
    {
        $user = User::factory()->create();
        $currentCopy = BookCopy::factory()->create();
        $legacyCopy = BookCopy::factory()->create();

        Reading::factory()->forReader($user)->forCopy($currentCopy)->create();

        $transaction = Transaction::factory()->create([
            'user_id' => $user->id,
            'type' => Transaction::TYPE_PRESTAMO,
            'status' => Transaction::STATUS_ACTIVA,
            'transaction_date' => '2026-11-07 08:00:00',
            'return_date' => null,
        ]);

        TransactionDetail::factory()->create([
            'transaction_id' => $transaction->id,
            'book_copy_id' => $legacyCopy->id,
            'status' => TransactionDetail::STATUS_PRESTADO,
        ]);

        $this->artisan('readings:migrate-legacy')->assertSuccessful();

        $this->assertSame(1, Reading::active()->count());
        $this->assertSame($currentCopy->id, Reading::active()->firstOrFail()->book_copy_id);

        $migrated = Reading::where('book_copy_id', $legacyCopy->id)->firstOrFail();
        $this->assertNotNull($migrated->finalized_at);
        $this->assertSame(1, $migrated->inspections()->count());
    }
}
