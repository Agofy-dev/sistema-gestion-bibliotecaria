<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\BookCopy;
use App\Models\Inspection;
use App\Models\Reading;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * F4-T8 · Migra las transacciones de préstamo legadas a lecturas en sala.
 *
 * Reglas de conversión:
 * - Sólo `transactions.type = 'prestamo'`.
 * - `reader_user_id` y `registered_by_user_id` = `transactions.user_id`
 *   (decisión de la fase: el legado no distinguía quién registró).
 * - `started_at` = `transaction_date`.
 * - Detalle `devuelto` → lectura finalizada + inspección BUENAS_CONDICIONES.
 * - Detalle `dañado` → inspección CON_DAÑOS.
 * - Detalle `perdido` → inspección CON_DAÑOS + ejemplar `PERDIDO`.
 * - Transacción abierta con varios detalles: la primera lectura se conserva
 *   activa y las demás se cierran administrativamente con inspección
 *   BUENAS_CONDICIONES (RN-02 solo permite una lectura activa por lector).
 * - Transacción cerrada con detalle aún `prestado`: se cierra igualmente.
 *
 * Es idempotente: una lectura se considera migrada cuando coinciden lector,
 * ejemplar y `started_at`. Las filas no mapeables se listan y, si se indica
 * `--report`, se exportan a CSV.
 */
class MigrateLegacyReadings extends Command
{
    protected $signature = 'readings:migrate-legacy
        {--dry-run : Calcula el resultado sin escribir en la base de datos}
        {--report= : Ruta del CSV para las filas no mapeadas}';

    protected $description = 'Migra las transacciones de préstamo legadas a lecturas en sala e inspecciones.';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');

        $created = 0;
        $active = 0;
        $finalized = 0;
        $inspections = 0;
        $copiesLost = 0;
        $skipped = 0;
        $unmapped = [];

        /** @var array<int, true> $activeReaders */
        $activeReaders = [];
        /** @var array<int, true> $activeCopies */
        $activeCopies = [];

        if (! $dryRun) {
            foreach (Reading::query()->active()->get(['reader_user_id', 'book_copy_id']) as $row) {
                $activeReaders[(int) $row->reader_user_id] = true;
                $activeCopies[(int) $row->book_copy_id] = true;
            }
        }

        Transaction::query()
            ->with(['details' => fn ($query) => $query->orderBy('id')])
            ->orderBy('id')
            ->each(function (Transaction $transaction) use (
                &$created,
                &$active,
                &$finalized,
                &$inspections,
                &$copiesLost,
                &$skipped,
                &$unmapped,
                &$activeReaders,
                &$activeCopies,
                $dryRun
            ): void {
                if ($transaction->type !== Transaction::TYPE_PRESTAMO) {
                    if ($transaction->details->isNotEmpty()) {
                        $unmapped[] = $this->unmappedRow($transaction, null, 'Transacción distinta de préstamo.');
                    }

                    return;
                }

                $isOpen = in_array($transaction->status, [Transaction::STATUS_ACTIVA, Transaction::STATUS_VENCIDA], true)
                    && $transaction->return_date === null;

                $startedAt = $transaction->transaction_date;

                foreach ($transaction->details as $detail) {
                    if (! in_array($detail->status, [
                        TransactionDetail::STATUS_PRESTADO,
                        TransactionDetail::STATUS_DEVUELTO,
                        TransactionDetail::STATUS_DANADO,
                        TransactionDetail::STATUS_PERDIDO,
                    ], true)) {
                        $unmapped[] = $this->unmappedRow($transaction, $detail, 'Estado de detalle desconocido: '.$detail->status);

                        continue;
                    }

                    $alreadyMigrated = Reading::query()
                        ->where('reader_user_id', $transaction->user_id)
                        ->where('book_copy_id', $detail->book_copy_id)
                        ->where('started_at', $startedAt)
                        ->exists();

                    if ($alreadyMigrated) {
                        $skipped++;

                        continue;
                    }

                    $closedAt = null;
                    $result = null;
                    $note = null;

                    if ($detail->status === TransactionDetail::STATUS_DEVUELTO) {
                        $closedAt = $transaction->return_date ?? $startedAt;
                        $result = Inspection::RESULT_BUENAS_CONDICIONES;
                    } elseif ($detail->status === TransactionDetail::STATUS_DANADO) {
                        $closedAt = $transaction->return_date ?? $startedAt;
                        $result = Inspection::RESULT_CON_DANOS;
                    } elseif ($detail->status === TransactionDetail::STATUS_PERDIDO) {
                        $closedAt = $transaction->return_date ?? $startedAt;
                        $result = Inspection::RESULT_CON_DANOS;
                    } else {
                        // Detalle aún prestado.
                        $canStayActive = $isOpen
                            && ! isset($activeReaders[(int) $transaction->user_id])
                            && ! isset($activeCopies[(int) $detail->book_copy_id]);

                        if (! $canStayActive) {
                            $closedAt = $transaction->return_date ?? $startedAt;
                            $result = Inspection::RESULT_BUENAS_CONDICIONES;
                            $note = 'Cierre administrativo de la migración: sólo se conserva una lectura activa por lector.';
                        }
                    }

                    $apply = function () use (
                        $transaction,
                        $detail,
                        $startedAt,
                        $closedAt,
                        $result,
                        $note,
                        &$created,
                        &$active,
                        &$finalized,
                        &$inspections,
                        &$copiesLost,
                        &$activeReaders,
                        &$activeCopies
                    ): void {
                        $reading = Reading::create([
                            'reader_user_id' => $transaction->user_id,
                            'book_copy_id' => $detail->book_copy_id,
                            'registered_by_user_id' => $transaction->user_id,
                            'started_at' => $startedAt,
                            'finalized_at' => $closedAt,
                        ]);

                        $created++;

                        if ($closedAt === null) {
                            $active++;
                        } else {
                            $finalized++;
                        }

                        if ($result !== null) {
                            Inspection::create([
                                'reading_id' => $reading->id,
                                'inspected_by_user_id' => $transaction->user_id,
                                'inspected_at' => $closedAt,
                                'result' => $result,
                                'observations' => trim(implode(' ', array_filter([
                                    'Migración del legado: transacción '.$transaction->code.' (detalle #'.$detail->id.').',
                                    $note,
                                ]))),
                                'corrects_inspection_id' => null,
                            ]);

                            $inspections++;
                        }

                        if ($detail->status === TransactionDetail::STATUS_PERDIDO) {
                            $copy = BookCopy::withTrashed()->find($detail->book_copy_id);

                            if ($copy !== null && $copy->operational_status !== BookCopy::STATUS_PERDIDO) {
                                if ($copy->trashed()) {
                                    $copy->forceFill(['operational_status' => BookCopy::STATUS_PERDIDO])->saveQuietly();
                                } else {
                                    $copy->update(['operational_status' => BookCopy::STATUS_PERDIDO]);
                                }

                                $copiesLost++;
                            }
                        }

                        if ($closedAt === null) {
                            $activeReaders[(int) $transaction->user_id] = true;
                            $activeCopies[(int) $detail->book_copy_id] = true;
                        }
                    };

                    if ($dryRun) {
                        $created++;

                        if ($closedAt === null) {
                            $active++;
                            $activeReaders[(int) $transaction->user_id] = true;
                            $activeCopies[(int) $detail->book_copy_id] = true;
                        } else {
                            $finalized++;
                        }

                        if ($result !== null) {
                            $inspections++;
                        }

                        if ($detail->status === TransactionDetail::STATUS_PERDIDO) {
                            $copiesLost++;
                        }

                        continue;
                    }

                    DB::transaction($apply);
                }
            });

        if ($this->option('report')) {
            $this->writeReport((string) $this->option('report'), $unmapped);
        }

        $this->newLine();
        $this->table(['Métrica', 'Valor'], [
            ['Modo', $dryRun ? 'dry-run (sin escrituras)' : 'aplicado'],
            ['Lecturas creadas', (string) $created],
            ['  · activas', (string) $active],
            ['  · finalizadas', (string) $finalized],
            ['Inspecciones creadas', (string) $inspections],
            ['Ejemplares marcados PERDIDO', (string) $copiesLost],
            ['Ya migradas (omitidas)', (string) $skipped],
            ['Filas no mapeadas', (string) count($unmapped)],
        ]);

        foreach ($unmapped as $row) {
            $this->warn(sprintf(
                'No mapeada: transacción %s (%s) detalle %s — %s',
                $row['transaction_code'] ?? '—',
                $row['transaction_id'],
                $row['detail_id'] ?? '—',
                $row['reason']
            ));
        }

        return self::SUCCESS;
    }

    /**
     * @return array<string, mixed>
     */
    private function unmappedRow(Transaction $transaction, ?TransactionDetail $detail, string $reason): array
    {
        return [
            'transaction_id' => $transaction->id,
            'transaction_code' => $transaction->code,
            'transaction_type' => $transaction->type,
            'detail_id' => $detail?->id,
            'detail_status' => $detail?->status,
            'reason' => $reason,
        ];
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     */
    private function writeReport(string $path, array $rows): void
    {
        $handle = fopen($path, 'wb');

        if ($handle === false) {
            $this->error('No se pudo abrir el archivo de reporte: '.$path);

            return;
        }

        fputcsv($handle, ['transaction_id', 'transaction_code', 'transaction_type', 'detail_id', 'detail_status', 'reason']);

        foreach ($rows as $row) {
            fputcsv($handle, [
                $row['transaction_id'],
                $row['transaction_code'],
                $row['transaction_type'],
                $row['detail_id'],
                $row['detail_status'],
                $row['reason'],
            ]);
        }

        fclose($handle);

        $this->info('Reporte de filas no mapeadas: '.$path);
    }
}
