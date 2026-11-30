<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\SanctionService;
use Illuminate\Console\Command;

/**
 * F5-T7 · Marca `CUMPLIDA` las suspensiones temporales vencidas.
 *
 * La sanción vence sola por `expires_at`: no se sella `closed_at` ni
 * `closed_by_user_id` porque no interviene el Director.
 */
class SanctionsExpire extends Command
{
    protected $signature = 'sanctions:expire';

    protected $description = 'Marca como CUMPLIDA las suspensiones temporales vencidas (RF-20).';

    public function handle(SanctionService $sanctions): int
    {
        $count = $sanctions->expireOverdue();

        $this->info("Sanciones vencidas actualizadas: {$count}.");

        return self::SUCCESS;
    }
}
