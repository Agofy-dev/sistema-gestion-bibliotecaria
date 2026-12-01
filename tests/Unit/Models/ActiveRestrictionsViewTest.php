<?php

declare(strict_types=1);

namespace Tests\Unit\Models;

use App\Models\Incident;
use App\Models\Permiso;
use App\Models\Sanction;
use App\Models\SanctionRule;
use App\Models\Usuario;
use App\Services\SanctionService;
use Database\Seeders\PermisoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * F5-T8 · Vista `v_restricciones_activas` (solo PostgreSQL).
 *
 * @group pgsql
 */
class ActiveRestrictionsViewTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('v_restricciones_activas solo existe en PostgreSQL; en SQLite se usa Usuario::restriccionesActivas().');
        }

        $this->seed(PermisoSeeder::class);
    }

    public function test_the_view_exposes_only_restrictions_of_active_sanctions(): void
    {
        $reader = Usuario::factory()->create();
        $director = Usuario::factory()->create();
        $permission = Permiso::query()->where('codigo', 'leer_en_sala')->firstOrFail();
        $rule = SanctionRule::factory()->restricting($permission)->create();
        $incident = Incident::factory()->pendingIncident()->create([
            'lector_id' => $reader->id,
        ]);

        $sanction = app(SanctionService::class)->apply($incident, $rule, $director);

        $rows = DB::table('v_restricciones_activas')->where('lector_id', $reader->id)->get();

        $this->assertCount(1, $rows);
        $this->assertSame('leer_en_sala', $rows->first()->permiso_codigo);
        $this->assertSame($sanction->id, $rows->first()->sanction_id);

        // Al levantar la sanción desaparece de la vista.
        app(SanctionService::class)->close($sanction, $director, Sanction::STATUS_LEVANTADA);

        $this->assertSame(
            0,
            DB::table('v_restricciones_activas')->where('lector_id', $reader->id)->count()
        );
    }
}
