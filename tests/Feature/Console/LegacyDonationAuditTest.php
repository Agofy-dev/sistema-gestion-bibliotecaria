<?php

declare(strict_types=1);

namespace Tests\Feature\Console;

use App\Models\BookCopy;
use App\Models\Donor;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class LegacyDonationAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_reports_donations_without_donor_and_unlinked_copies(): void
    {
        $nullDonorCopy = BookCopy::factory()->create(['barcode' => 'AUDIT-NULL-1']);
        $nullDonor = Transaction::factory()->create([
            'type' => Transaction::TYPE_DONACION,
            'donor_id' => null,
            'code' => 'TRX-AUDIT-NULL',
        ]);
        TransactionDetail::factory()->create([
            'transaction_id' => $nullDonor->id,
            'book_copy_id' => $nullDonorCopy->id,
        ]);

        $donor = Donor::factory()->create();
        $unlinkedCopy = BookCopy::factory()->create(['barcode' => 'AUDIT-LINK-1']);
        $withDonor = Transaction::factory()->create([
            'type' => Transaction::TYPE_DONACION,
            'donor_id' => $donor->id,
            'code' => 'TRX-AUDIT-DONOR',
        ]);
        TransactionDetail::factory()->create([
            'transaction_id' => $withDonor->id,
            'book_copy_id' => $unlinkedCopy->id,
        ]);

        $exitCode = Artisan::call('donations:audit-legacy');
        $output = Artisan::output();

        $this->assertSame(0, $exitCode);
        $this->assertStringContainsString('TRX-AUDIT-NULL', $output);
        $this->assertStringContainsString('TRX-AUDIT-DONOR', $output);
        $this->assertStringContainsString('AUDIT-NULL-1', $output);
        $this->assertStringContainsString('AUDIT-LINK-1', $output);
        $this->assertStringContainsString('Hallazgos: 2', $output);
    }

    public function test_fail_on_findings_returns_failure_exit_code(): void
    {
        $copy = BookCopy::factory()->create();
        $transaction = Transaction::factory()->create([
            'type' => Transaction::TYPE_DONACION,
            'donor_id' => null,
            'code' => 'TRX-AUDIT-FAIL',
        ]);
        TransactionDetail::factory()->create([
            'transaction_id' => $transaction->id,
            'book_copy_id' => $copy->id,
        ]);

        $this->assertSame(1, Artisan::call('donations:audit-legacy', ['--fail-on-findings' => true]));
    }

    public function test_export_writes_a_csv_with_the_findings(): void
    {
        $copy = BookCopy::factory()->create(['barcode' => 'AUDIT-CSV-1']);
        $transaction = Transaction::factory()->create([
            'type' => Transaction::TYPE_DONACION,
            'donor_id' => null,
            'code' => 'TRX-AUDIT-CSV',
        ]);
        TransactionDetail::factory()->create([
            'transaction_id' => $transaction->id,
            'book_copy_id' => $copy->id,
        ]);

        $path = tempnam(sys_get_temp_dir(), 'donation-audit-').'.csv';

        Artisan::call('donations:audit-legacy', ['--export' => $path]);
        $csv = file_get_contents($path);

        $this->assertNotFalse($csv);
        $this->assertStringContainsString('issue,transaction_id,code,transaction_date,detail_id,book_copy_id,barcode', $csv);
        $this->assertStringContainsString('sin_donante', $csv);
        $this->assertStringContainsString('TRX-AUDIT-CSV', $csv);
        $this->assertStringContainsString('AUDIT-CSV-1', $csv);

        @unlink($path);
    }

    public function test_reports_no_findings_on_a_clean_database(): void
    {
        $this->assertSame(0, Artisan::call('donations:audit-legacy'));
        $output = Artisan::output();

        $this->assertStringContainsString('No hay transacciones de donación sin donante.', $output);
        $this->assertStringContainsString('Hallazgos: 0', $output);
    }
}
