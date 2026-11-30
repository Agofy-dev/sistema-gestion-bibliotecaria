<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AuditLegacyDonations extends Command
{
    /**
     * @var string
     */
    protected $signature = 'donations:audit-legacy
                            {--export= : Ruta CSV donde exportar las filas sin vínculo}
                            {--fail-on-findings : Devuelve exit code 1 si hay filas sin mapear}';

    /**
     * @var string
     */
    protected $description = 'Audita las transacciones de donación del legado que no pudieron vincularse a una donación.';

    public function handle(): int
    {
        if (! Schema::hasTable('transactions') || ! Schema::hasTable('transaction_details')) {
            $this->warn('Las tablas legadas transactions/transaction_details ya no existen; no hay nada que auditar.');

            return self::SUCCESS;
        }

        $unmappedTransactions = DB::table('transactions as t')
            ->leftJoin('transaction_details as d', 'd.transaction_id', '=', 't.id')
            ->leftJoin('book_copies as c', 'c.id', '=', 'd.book_copy_id')
            ->where('t.type', 'donacion')
            ->whereNull('t.donor_id')
            ->orderBy('t.id')
            ->get([
                't.id as transaction_id',
                't.code',
                't.transaction_date',
                't.status',
                'd.id as detail_id',
                'c.id as book_copy_id',
                'c.barcode',
            ]);

        $unlinkedCopies = DB::table('transactions as t')
            ->join('transaction_details as d', 'd.transaction_id', '=', 't.id')
            ->join('book_copies as c', 'c.id', '=', 'd.book_copy_id')
            ->where('t.type', 'donacion')
            ->whereNotNull('t.donor_id')
            ->whereNull('c.donation_id')
            ->orderBy('t.id')
            ->get([
                't.id as transaction_id',
                't.code',
                't.transaction_date',
                'd.id as detail_id',
                'c.id as book_copy_id',
                'c.barcode',
            ]);

        $donationTransactions = DB::table('transactions')->where('type', 'donacion')->count();
        $withDonor = DB::table('transactions')->where('type', 'donacion')->whereNotNull('donor_id')->count();
        $withoutDonor = DB::table('transactions')->where('type', 'donacion')->whereNull('donor_id')->count();
        $legacyDonations = DB::table('donations')->where('description', 'like', 'Donación histórica %')->count();

        $this->info('Auditoría de donaciones del legado');
        $this->line("Transacciones de donación: {$donationTransactions} (con donante: {$withDonor}; sin donante: {$withoutDonor}).");
        $this->line("Donaciones creadas por el backfill: {$legacyDonations}.");

        if ($unmappedTransactions->isNotEmpty()) {
            $this->newLine();
            $this->warn('Transacciones de donación sin donante (no mapeables):');
            $this->table(
                ['Transacción', 'Código', 'Fecha', 'Detalle', 'Ejemplar', 'Código de barras'],
                $unmappedTransactions->map(fn (object $row): array => [
                    $row->transaction_id,
                    $row->code,
                    (string) $row->transaction_date,
                    $row->detail_id ?? '—',
                    $row->book_copy_id ?? '—',
                    $row->barcode ?? '—',
                ])->all()
            );
        } else {
            $this->info('No hay transacciones de donación sin donante.');
        }

        if ($unlinkedCopies->isNotEmpty()) {
            $this->newLine();
            $this->warn('Ejemplares de transacciones con donante que siguen sin donation_id:');
            $this->table(
                ['Transacción', 'Código', 'Fecha', 'Detalle', 'Ejemplar', 'Código de barras'],
                $unlinkedCopies->map(fn (object $row): array => [
                    $row->transaction_id,
                    $row->code,
                    (string) $row->transaction_date,
                    $row->detail_id,
                    $row->book_copy_id,
                    $row->barcode,
                ])->all()
            );
        } else {
            $this->info('Todos los ejemplares de donaciones con donante están vinculados.');
        }

        $findings = $unmappedTransactions->count() + $unlinkedCopies->count();

        if ($this->option('export')) {
            $path = (string) $this->option('export');
            $handle = @fopen($path, 'w');

            if ($handle === false) {
                $this->error("No se pudo abrir el archivo de exportación: {$path}");

                return self::FAILURE;
            }

            fputcsv($handle, ['issue', 'transaction_id', 'code', 'transaction_date', 'detail_id', 'book_copy_id', 'barcode']);

            foreach ($unmappedTransactions as $row) {
                fputcsv($handle, [
                    'sin_donante',
                    $row->transaction_id,
                    $row->code,
                    (string) $row->transaction_date,
                    $row->detail_id,
                    $row->book_copy_id,
                    $row->barcode,
                ]);
            }

            foreach ($unlinkedCopies as $row) {
                fputcsv($handle, [
                    'con_donante_sin_vinculo',
                    $row->transaction_id,
                    $row->code,
                    (string) $row->transaction_date,
                    $row->detail_id,
                    $row->book_copy_id,
                    $row->barcode,
                ]);
            }

            fclose($handle);
            $this->info("Exportado: {$path}");
        }

        $this->newLine();
        $this->line("Hallazgos: {$findings} fila(s) sin vínculo.");

        if ($findings > 0 && $this->option('fail-on-findings')) {
            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
