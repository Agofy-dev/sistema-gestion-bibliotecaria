<?php

declare(strict_types=1);

namespace Tests\Feature\Sanciones;

use App\Models\Incidencia;
use App\Models\Rol;
use App\Models\Sancion;
use App\Models\ReglaSancion;
use App\Models\Usuario;
use Database\Seeders\PermisoSeeder;
use Database\Seeders\RolPermisoSeeder;
use Database\Seeders\RolSeeder;
use Database\Seeders\ReglaSancionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * F5-T7 · HTTP de sanciones: Director y Bibliotecario aplican y cierran (RN-10).
 */
class SancionControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolSeeder::class);
        $this->seed(PermisoSeeder::class);
        $this->seed(RolPermisoSeeder::class);
        $this->seed(ReglaSancionSeeder::class);
    }

    private function userWithRole(string $roleKey): Usuario
    {
        return Usuario::factory()->create([
            'rol_id' => Rol::porClave($roleKey)->id,
        ]);
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/sanciones')->assertRedirect('/login');
        $this->post('/sanciones', [])->assertRedirect('/login');
    }

    public function test_el_lector_no_gestiona_sanciones(): void
    {
        $incident = Incidencia::factory()->pendiente()->create();
        $rule = ReglaSancion::factory()->create();
        $lector = $this->userWithRole('lector');

        $this->actingAs($lector)->get('/sanciones')->assertForbidden();
        $this->actingAs($lector)->post('/sanciones', [
            'incidencia_id' => $incident->id,
            'regla_sancion_id' => $rule->id,
        ])->assertForbidden();

        $this->assertSame(0, Sancion::count());
    }

    public function test_el_bibliotecario_lista_y_aplica_sanciones(): void
    {
        $librarian = $this->userWithRole('bibliotecario');
        $incident = Incidencia::factory()->pendiente()->create();
        $rule = ReglaSancion::query()->where('conducta', 'Reincidencia en daños')->firstOrFail();

        $this->actingAs($librarian)->get('/sanciones')
            ->assertOk()
            ->assertSee('Sanciones');

        $this->actingAs($librarian)->post('/sanciones', [
            'incidencia_id' => $incident->id,
            'regla_sancion_id' => $rule->id,
        ])->assertSessionHasNoErrors();

        $this->assertSame(1, Sancion::count());
        $this->assertSame($librarian->id, Sancion::firstOrFail()->decidido_por_id);
    }

    public function test_the_director_applies_a_sanction_from_an_incident(): void
    {
        $director = $this->userWithRole('director');
        $incident = Incidencia::factory()->pendiente()->create();
        $rule = ReglaSancion::query()->where('conducta', 'Reincidencia en daños')->firstOrFail();

        $response = $this->actingAs($director)->post('/sanciones', [
            'incidencia_id' => $incident->id,
            'regla_sancion_id' => $rule->id,
        ]);

        $sanction = Sancion::firstOrFail();

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('sanciones.mostrar', $sanction));

        $this->assertSame($incident->id, $sanction->incidencia_id);
        $this->assertSame($director->id, $sanction->decidido_por_id);
        $this->assertSame(Sancion::ESTADO_VIGENTE, $sanction->estado);
        $this->assertNotNull($sanction->vence_en);
        $this->assertSame(Incidencia::ESTADO_SANCIONADA, $incident->fresh()->estado);
        $this->assertSame(['leer_en_sala'], $sanction->permisos->pluck('codigo')->all());
    }

    public function test_a_second_sanction_for_the_same_incident_returns_422(): void
    {
        $director = $this->userWithRole('director');
        $incident = Incidencia::factory()->pendiente()->create();
        $rule = ReglaSancion::factory()->create();

        $this->actingAs($director)->post('/sanciones', [
            'incidencia_id' => $incident->id,
            'regla_sancion_id' => $rule->id,
        ])->assertSessionHasNoErrors();

        $this->actingAs($director)->post('/sanciones', [
            'incidencia_id' => $incident->id,
            'regla_sancion_id' => $rule->id,
        ])->assertSessionHasErrors('incidencia_id');

        $this->assertSame(1, Sancion::count());
    }

    public function test_an_inactive_rule_returns_422(): void
    {
        $director = $this->userWithRole('director');
        $incident = Incidencia::factory()->pendiente()->create();
        $rule = ReglaSancion::factory()->inactiva()->create();

        $this->actingAs($director)->post('/sanciones', [
            'incidencia_id' => $incident->id,
            'regla_sancion_id' => $rule->id,
        ])->assertSessionHasErrors('regla_sancion_id');

        $this->assertSame(0, Sancion::count());
    }

    public function test_the_director_closes_a_sanction_and_the_seal_is_kept(): void
    {
        $director = $this->userWithRole('director');
        $incident = Incidencia::factory()->sancionada()->create();
        $sanction = Sancion::factory()->paraIncidencia($incident)->vigente()->create();

        $this->actingAs($director)->patch(route('sanciones.cerrar', $sanction), [
            'resultado' => Sancion::ESTADO_CUMPLIDA,
        ])->assertSessionHasNoErrors()->assertRedirect(route('sanciones.mostrar', $sanction));

        $sanction->refresh();

        $this->assertSame(Sancion::ESTADO_CUMPLIDA, $sanction->estado);
        $this->assertNotNull($sanction->cerrada_en);
        $this->assertSame($director->id, $sanction->cerrado_por_id);
    }

    public function test_an_invalid_outcome_returns_422(): void
    {
        $director = $this->userWithRole('director');
        $sanction = Sancion::factory()->vigente()->create();

        $this->actingAs($director)->patch(route('sanciones.cerrar', $sanction), [
            'resultado' => 'OTRO',
        ])->assertSessionHasErrors('resultado');
    }

    public function test_the_director_sees_the_index_and_show_views(): void
    {
        $director = $this->userWithRole('director');
        $sanction = Sancion::factory()->vigente()->create();

        $this->actingAs($director)->get('/sanciones')
            ->assertOk()
            ->assertSee('Sanciones');

        $this->actingAs($director)->get(route('sanciones.mostrar', $sanction))
            ->assertOk()
            ->assertSee('Detalle de la sanción')
            ->assertSee('Instantánea de la regla aplicada');
    }

    public function test_the_incident_show_now_offers_the_sanction_form(): void
    {
        $director = $this->userWithRole('director');
        $incident = Incidencia::factory()->pendiente()->create();

        $this->actingAs($director)->get(route('incidencias.mostrar', $incident))
            ->assertOk()
            ->assertSee('Registrar sanción')
            ->assertSee('Aplicar sanción');
    }
}
