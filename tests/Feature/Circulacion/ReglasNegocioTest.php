<?php

declare(strict_types=1);

namespace Tests\Feature\Circulacion;

use App\Models\Ejemplar;
use App\Models\Inspeccion;
use App\Models\Lectura;
use App\Models\Rol;
use App\Models\Usuario;
use Database\Seeders\PermisoSeeder;
use Database\Seeders\RolPermisoSeeder;
use Database\Seeders\RolSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * F4-T9 · Demostración de las reglas RN-02…RN-06 sobre la circulación.
 *
 * Cada test nombra la regla que protege para que el gate G4 pueda verificarse
 * por inspección directa.
 */
class ReglasNegocioTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolSeeder::class);
        $this->seed(PermisoSeeder::class);
        $this->seed(RolPermisoSeeder::class);
    }

    private function userWithRole(string $roleKey): Usuario
    {
        return Usuario::factory()->create([
            'rol_id' => Rol::porClave($roleKey)->id,
        ]);
    }

    public function test_rn02_a_reader_can_hold_three_active_readings_but_not_a_fourth(): void
    {
        $librarian = $this->userWithRole('bibliotecario');
        $reader = $this->userWithRole('lector');

        foreach ([1, 2, 3] as $sequence) {
            $this->actingAs($librarian)->post('/lecturas', [
                'lector_id' => $reader->id,
                'ejemplar_id' => Ejemplar::factory()->create()->id,
            ])->assertRedirect();
        }

        $this->actingAs($librarian)->post('/lecturas', [
            'lector_id' => $reader->id,
            'ejemplar_id' => Ejemplar::factory()->create()->id,
        ])->assertSessionHasErrors('lector_id');

        $this->assertSame(3, Lectura::activas()->count());
    }

    public function test_rn02_a_copy_cannot_be_in_two_active_readings(): void
    {
        $librarian = $this->userWithRole('bibliotecario');
        $ejemplar = Ejemplar::factory()->create();

        $this->actingAs($librarian)->post('/lecturas', [
            'lector_id' => $this->userWithRole('lector')->id,
            'ejemplar_id' => $ejemplar->id,
        ])->assertRedirect();

        $this->actingAs($librarian)->post('/lecturas', [
            'lector_id' => $this->userWithRole('lector')->id,
            'ejemplar_id' => $ejemplar->id,
        ])->assertSessionHasErrors('ejemplar_id');

        $this->assertSame(1, Lectura::activas()->count());
    }

    public function test_rn02_the_database_allows_active_readings_of_the_same_reader_up_to_the_service_limit(): void
    {
        $reader = Usuario::factory()->create();
        $registeredBy = Usuario::factory()->create();

        foreach ([1, 2, 3] as $sequence) {
            DB::table('lecturas')->insert([
                'lector_id' => $reader->id,
                'ejemplar_id' => Ejemplar::factory()->create()->id,
                'registrado_por_id' => $registeredBy->id,
                'iniciada_en' => now(),
                'finalizada_en' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // El límite de 3 es una regla del servicio con bloqueo del lector; el
        // motor ya no impone una única lectura activa por lector.
        $this->assertSame(3, Lectura::activas()->where('lector_id', $reader->id)->count());
    }

    public function test_rn09_the_schedule_does_not_block_when_validation_is_disabled(): void
    {
        // phpunit.xml deja BIBLIOTECA_VALIDAR_HORARIO=false: la suite no
        // depende de la hora real (los tests del horario lo activan).
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-11-30 03:15:00'));

        $librarian = $this->userWithRole('bibliotecario');
        $reader = $this->userWithRole('lector');

        $this->actingAs($librarian)->post('/lecturas', [
            'lector_id' => $reader->id,
            'ejemplar_id' => Ejemplar::factory()->create()->id,
        ])->assertRedirect();

        $this->actingAs($librarian)->get('/lecturas')->assertOk();
        $this->assertSame(1, Lectura::activas()->count());
    }

    public function test_rn03_an_active_reading_never_expires_with_time(): void
    {
        $librarian = $this->userWithRole('bibliotecario');

        $reading = Lectura::factory()->create([
            'iniciada_en' => now()->subYear(),
        ]);

        $this->travel(2)->years();

        $this->assertTrue($reading->fresh()->estaActiva());
        $this->assertSame(1, Lectura::activas()->count());
        $this->assertNull($reading->fresh()->finalizada_en);

        $this->actingAs($librarian)
            ->get("/lecturas/{$reading->id}")
            ->assertOk()
            ->assertSee('Activa');
    }

    public function test_rn04_finalizing_creates_the_inspection_and_seals_the_reading(): void
    {
        $librarian = $this->userWithRole('bibliotecario');
        $reading = Lectura::factory()->create();

        $this->actingAs($librarian)->patch("/lecturas/{$reading->id}/finalizar", [
            'resultado' => Inspeccion::RESULTADO_BUENAS_CONDICIONES,
            'observaciones' => 'Sin novedades.',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $reading->refresh();

        $this->assertFalse($reading->estaActiva());
        $this->assertNotNull($reading->finalizada_en);
        $this->assertSame(1, $reading->inspecciones()->count());
    }

    public function test_rn04_there_is_no_return_endpoint_without_inspection(): void
    {
        $this->assertFalse(Route::has('transactions.return'));
        $this->assertFalse(Route::has('lecturas.devolucion'));

        $librarian = $this->userWithRole('bibliotecario');
        $reading = Lectura::factory()->create();

        $this->actingAs($librarian)
            ->patch("/lecturas/{$reading->id}/finalizar", ['resultado' => ''])
            ->assertSessionHasErrors('resultado');

        $this->assertTrue($reading->refresh()->estaActiva());
        $this->assertSame(0, $reading->inspecciones()->count());
    }

    public function test_rn05_restricted_copies_are_explicitly_flagged_in_inventory(): void
    {
        $ordinary = Ejemplar::factory()->create();
        $restricted = Ejemplar::factory()->restringido()->create();

        $this->assertFalse($ordinary->es_restringido);
        $this->assertTrue($restricted->es_restringido);

        $librarian = $this->userWithRole('bibliotecario');

        $this->actingAs($librarian)
            ->get('/ejemplares?es_restringido=1')
            ->assertOk()
            ->assertSee($restricted->cota)
            ->assertDontSee($ordinary->cota);
    }

    public function test_rn06_only_the_director_operates_a_restricted_copy(): void
    {
        $librarian = $this->userWithRole('bibliotecario');
        $director = $this->userWithRole('director');
        $reader = $this->userWithRole('lector');
        $restricted = Ejemplar::factory()->restringido()->create();

        $this->actingAs($librarian)->post('/lecturas', [
            'lector_id' => $reader->id,
            'ejemplar_id' => $restricted->id,
        ])->assertForbidden();

        $this->actingAs($director)->post('/lecturas', [
            'lector_id' => $reader->id,
            'ejemplar_id' => $restricted->id,
        ])->assertSessionHasNoErrors()->assertRedirect();

        $reading = Lectura::firstOrFail();

        $this->actingAs($librarian)
            ->patch("/lecturas/{$reading->id}/finalizar", ['resultado' => Inspeccion::RESULTADO_BUENAS_CONDICIONES])
            ->assertForbidden();

        $this->actingAs($director)
            ->patch("/lecturas/{$reading->id}/finalizar", ['resultado' => Inspeccion::RESULTADO_BUENAS_CONDICIONES])
            ->assertSessionHasNoErrors()
            ->assertRedirect();
    }

    public function test_rn07_restricted_readings_are_audited(): void
    {
        $director = $this->userWithRole('director');
        $reader = $this->userWithRole('lector');
        $restricted = Ejemplar::factory()->restringido()->create();

        $this->actingAs($director)->post('/lecturas', [
            'lector_id' => $reader->id,
            'ejemplar_id' => $restricted->id,
        ])->assertRedirect();

        $this->assertDatabaseHas('activity_log', [
            'subject_type' => Lectura::class,
            'causer_id' => $director->id,
        ]);
    }

    public function test_rn04_corrections_are_unique_and_belong_to_the_same_reading(): void
    {
        $librarian = $this->userWithRole('bibliotecario');
        $reading = Lectura::factory()->finalizada()->create();
        $original = Inspeccion::factory()->conDanios()->create(['lectura_id' => $reading->id]);

        $this->actingAs($librarian)
            ->patch("/inspecciones/{$original->id}/corregir", [
                'resultado' => Inspeccion::RESULTADO_BUENAS_CONDICIONES,
                'observaciones' => 'Daño superficial.',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $correction = Inspeccion::whereNotNull('corrige_inspeccion_id')->firstOrFail();
        $this->assertSame($reading->id, $correction->lectura_id);

        $this->actingAs($librarian)
            ->patch("/inspecciones/{$original->id}/corregir", [
                'resultado' => Inspeccion::RESULTADO_CON_DANOS,
            ])
            ->assertSessionHasErrors('resultado');

        $this->assertSame(2, Inspeccion::count());
    }

    public function test_a_lector_cannot_gestionar_lecturas_or_inspections(): void
    {
        $lector = $this->userWithRole('lector');
        $reading = Lectura::factory()->finalizada()->create();
        $inspection = Inspeccion::factory()->create(['lectura_id' => $reading->id]);

        $this->actingAs($lector)->get('/lecturas')->assertForbidden();
        $this->actingAs($lector)->get('/lecturas/crear')->assertForbidden();
        $this->actingAs($lector)->get("/lecturas/{$reading->id}")->assertForbidden();
        $this->actingAs($lector)
            ->patch("/lecturas/{$reading->id}/finalizar", ['resultado' => Inspeccion::RESULTADO_BUENAS_CONDICIONES])
            ->assertForbidden();
        $this->actingAs($lector)
            ->patch("/inspecciones/{$inspection->id}/corregir", ['resultado' => Inspeccion::RESULTADO_CON_DANOS])
            ->assertForbidden();
    }
}
