<?php

declare(strict_types=1);

namespace Tests\Unit\Models;

use App\Models\Incidencia;
use App\Models\Permiso;
use App\Models\Sancion;
use App\Models\ReglaSancion;
use App\Models\Usuario;
use App\Services\ServicioSanciones;
use Database\Seeders\PermisoSeeder;
use Database\Seeders\RolPermisoSeeder;
use Database\Seeders\RolSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * F5-T8 · Restricciones efectivas de sanciones vigentes (RF-20).
 */
class ActiveRestrictionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolSeeder::class);
        $this->seed(PermisoSeeder::class);
        $this->seed(RolPermisoSeeder::class);
    }

    private function reader(): Usuario
    {
        return Usuario::factory()->create();
    }

    private function sanctionRestricting(Usuario $reader, string $permissionName): Sancion
    {
        $permission = Permiso::query()->where('codigo', $permissionName)->firstOrFail();
        $rule = ReglaSancion::factory()->restringiendo($permission)->create();

        $incident = Incidencia::factory()->pendiente()->create([
            'lector_id' => $reader->id,
        ]);

        return app(ServicioSanciones::class)->aplicar($incident, $rule, Usuario::factory()->create());
    }

    public function test_an_active_sanction_removes_the_permission_from_the_reader(): void
    {
        $reader = $this->reader();
        $before = $reader->permisosEfectivos();

        $this->assertContains('leer_en_sala', $before);

        $this->sanctionRestricting($reader, 'leer_en_sala');

        $fresh = $reader->fresh();

        $this->assertSame(['leer_en_sala'], $fresh->restriccionesActivas());
        $this->assertTrue($fresh->tieneRestriccionActiva('leer_en_sala'));
        $this->assertFalse($fresh->tienePermiso('leer_en_sala'));
        $this->assertNotContains('leer_en_sala', $fresh->permisosEfectivos());
        $this->assertContains('consultar_catalogo', $fresh->permisosEfectivos());
    }

    public function test_a_lifted_sanction_restores_the_permission(): void
    {
        $reader = $this->reader();
        $director = Usuario::factory()->create();
        $sanction = $this->sanctionRestricting($reader, 'leer_en_sala');

        app(ServicioSanciones::class)->cerrar($sanction, $director, Sancion::ESTADO_LEVANTADA);

        $fresh = $reader->fresh();

        $this->assertSame([], $fresh->restriccionesActivas());
        $this->assertTrue($fresh->tienePermiso('leer_en_sala'));
    }

    public function test_a_completed_sanction_restores_the_permission(): void
    {
        $reader = $this->reader();
        $director = Usuario::factory()->create();
        $sanction = $this->sanctionRestricting($reader, 'leer_en_sala');

        app(ServicioSanciones::class)->cerrar($sanction, $director, Sancion::ESTADO_CUMPLIDA);

        $this->assertSame([], $reader->fresh()->restriccionesActivas());
        $this->assertTrue($reader->fresh()->tienePermiso('leer_en_sala'));
    }

    public function test_an_expired_sanction_restores_the_permission(): void
    {
        $reader = $this->reader();
        $sanction = $this->sanctionRestricting($reader, 'leer_en_sala');

        $sanction->update([
            'medida_instantanea' => ReglaSancion::MEDIDA_SUSPENSION_TEMPORAL,
            'dias_duracion_instantanea' => 30,
            'vence_en' => now()->subDay(),
        ]);

        app(ServicioSanciones::class)->expirarVencidas();

        $fresh = $reader->fresh();

        $this->assertSame([], $fresh->restriccionesActivas());
        $this->assertTrue($fresh->tienePermiso('leer_en_sala'));
    }

    public function test_a_current_sanction_with_a_past_expiry_no_longer_restricts(): void
    {
        $reader = $this->reader();
        $sanction = $this->sanctionRestricting($reader, 'leer_en_sala');

        // La suspensión sigue VIGENTE porque `sanciones:expirar` aún no corrió,
        // pero su `vence_en` ya pasó: no debe restringir en autorización.
        $sanction->update([
            'medida_instantanea' => ReglaSancion::MEDIDA_SUSPENSION_TEMPORAL,
            'dias_duracion_instantanea' => 30,
            'vence_en' => now()->subMinute(),
        ]);

        $fresh = $reader->fresh();

        $this->assertSame(Sancion::ESTADO_VIGENTE, $sanction->fresh()->estado);
        $this->assertSame([], $fresh->restriccionesActivas());
        $this->assertFalse($fresh->tieneRestriccionActiva('leer_en_sala'));
        $this->assertTrue($fresh->tienePermiso('leer_en_sala'));
    }

    public function test_a_current_sanction_with_a_future_expiry_still_restricts(): void
    {
        $reader = $this->reader();
        $sanction = $this->sanctionRestricting($reader, 'leer_en_sala');

        $sanction->update([
            'medida_instantanea' => ReglaSancion::MEDIDA_SUSPENSION_TEMPORAL,
            'dias_duracion_instantanea' => 30,
            'vence_en' => now()->addDay(),
        ]);

        $fresh = $reader->fresh();

        $this->assertSame(['leer_en_sala'], $fresh->restriccionesActivas());
        $this->assertTrue($fresh->tieneRestriccionActiva('leer_en_sala'));
        $this->assertFalse($fresh->tienePermiso('leer_en_sala'));
    }

    public function test_restrictions_do_not_affect_other_readers(): void
    {
        $reader = $this->reader();
        $other = $this->reader();

        $this->sanctionRestricting($reader, 'leer_en_sala');

        $this->assertSame([], $other->fresh()->restriccionesActivas());
        $this->assertTrue($other->fresh()->tienePermiso('leer_en_sala'));
    }

    public function test_only_lector_permissions_can_be_restricted(): void
    {
        $reader = $this->reader();
        $this->sanctionRestricting($reader, 'leer_en_sala');

        $restrictions = $reader->fresh()->restriccionesActivas();

        $this->assertEmpty(array_diff($restrictions, Permiso::PERMISOS_LECTOR));
    }
}
