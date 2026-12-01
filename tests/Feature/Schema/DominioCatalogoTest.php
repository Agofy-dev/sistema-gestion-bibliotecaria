<?php

declare(strict_types=1);

namespace Tests\Feature\Schema;

use App\Models\Donation;
use App\Models\Ejemplar;
use App\Models\Incident;
use App\Models\Inspection;
use App\Models\Rol;
use App\Models\Sanction;
use App\Models\SanctionRule;
use App\Models\Usuario;
use Database\Seeders\RolSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * F7-T3 · Replica en SQLite los 11 dominios del diccionario mediante los
 * catálogos de la aplicación. Los CHECK reales corren en PostgreSQL
 * (`PostgresIntegrityTest`, `@group pgsql`).
 */
class DominioCatalogoTest extends TestCase
{
    use RefreshDatabase;

    public function test_los_once_dominios_coinciden_con_el_diccionario(): void
    {
        $this->seed(RolSeeder::class);

        $this->assertSame(
            ['bibliotecario', 'director', 'lector'],
            Rol::query()->orderBy('nombre')->pluck('nombre')->all()
        );

        $this->assertSame(['ACTIVA', 'DESHABILITADA'], [Usuario::ESTADO_ACTIVA, Usuario::ESTADO_DESHABILITADA]);
        $this->assertSame(
            ['ACTIVO', 'PERDIDO', 'DE_BAJA'],
            [Ejemplar::ESTADO_ACTIVO, Ejemplar::ESTADO_PERDIDO, Ejemplar::ESTADO_DE_BAJA]
        );
        $this->assertSame(
            ['BIBLIOGRAFICA', 'ARTICULOS', 'MONETARIA'],
            array_keys(Donation::types())
        );
        $this->assertSame(
            ['RECIBIDA', 'ACEPTADA', 'RECHAZADA'],
            array_keys(Donation::statuses())
        );
        $this->assertSame(
            ['BOLIVARES', 'DOLARES', 'EUROS'],
            array_keys(Donation::currencies())
        );
        $this->assertSame(
            ['BUENAS_CONDICIONES', 'CON_DAÑOS'],
            array_keys(Inspection::RESULTS)
        );
        $this->assertSame(
            ['PENDIENTE', 'SANCIONADA', 'SIN_SANCION'],
            array_keys(Incident::STATUSES)
        );
        $this->assertSame(
            ['BAJO', 'MEDIO', 'ALTO'],
            array_keys(SanctionRule::SEVERITIES)
        );
        $this->assertSame(
            ['AMONESTACION', 'SUSPENSION_TEMPORAL', 'REPOSICION_EJEMPLAR', 'BLOQUEO_DEFINITIVO'],
            array_keys(SanctionRule::MEASURES)
        );
        $this->assertSame(
            ['VIGENTE', 'LEVANTADA', 'CUMPLIDA'],
            array_keys(Sanction::STATUSES)
        );
    }
}
