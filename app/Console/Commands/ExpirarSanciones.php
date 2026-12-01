<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\ServicioSanciones;
use Illuminate\Console\Command;

/**
 * F5-T7 · Marca `CUMPLIDA` las suspensiones temporales vencidas.
 *
 * La sanción vence sola por `vence_en`: no se sella `cerrada_en` ni
 * `cerrado_por_id` porque no interviene el Director.
 */
class ExpirarSanciones extends Command
{
    protected $signature = 'sanciones:expirar';

    protected $description = 'Marca como CUMPLIDA las suspensiones temporales vencidas (RF-20).';

    public function handle(ServicioSanciones $sanciones): int
    {
        $cantidad = $sanciones->expirarVencidas();

        $this->info("Sanciones vencidas actualizadas: {$cantidad}.");

        return self::SUCCESS;
    }
}
