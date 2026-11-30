<?php

declare(strict_types=1);

namespace Tests\Feature\Schema;

use App\Models\BookCopy;
use App\Models\Donation;
use App\Models\Incident;
use App\Models\Inspection;
use App\Models\Role;
use App\Models\Sanction;
use App\Models\SanctionRule;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * F7-T3 · Replica en SQLite los 11 dominios del diccionario mediante los
 * catálogos de la aplicación. Los CHECK reales corren en PostgreSQL
 * (`PostgresIntegrityTest`, `@group pgsql`).
 */
class DomainCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_eleven_domains_match_the_dictionary(): void
    {
        $this->seed(RoleSeeder::class);

        $this->assertSame(
            ['bibliotecario', 'director', 'lector'],
            Role::query()->orderBy('nombre')->pluck('nombre')->all()
        );

        $this->assertSame(['ACTIVA', 'DESHABILITADA'], [User::STATUS_ACTIVA, User::STATUS_DESHABILITADA]);
        $this->assertSame(
            ['ACTIVO', 'PERDIDO', 'DE_BAJA'],
            [BookCopy::STATUS_ACTIVO, BookCopy::STATUS_PERDIDO, BookCopy::STATUS_DE_BAJA]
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
