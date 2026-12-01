<?php

declare(strict_types=1);

namespace Tests\Feature\Readers;

use App\Models\Libro;
use App\Models\Ejemplar;
use App\Models\Incidencia;
use App\Models\Permiso;
use App\Models\Lectura;
use App\Models\Rol;
use App\Models\Sancion;
use App\Models\ReglaSancion;
use App\Models\Usuario;
use Database\Seeders\PermisoSeeder;
use Database\Seeders\RolPermisoSeeder;
use Database\Seeders\RolSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * F6-T4 · CU-07: estado del lector y aislamiento por usuario.
 */
class ReaderStatusTest extends TestCase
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

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/my-status')->assertRedirect('/login');
    }

    public function test_all_three_roles_see_their_own_status(): void
    {
        foreach (['lector', 'bibliotecario', 'director'] as $roleKey) {
            $user = $this->userWithRole($roleKey);

            $this->actingAs($user)
                ->get('/my-status')
                ->assertOk()
                ->assertSee('Mi estado')
                ->assertSee($user->nombre_completo)
                ->assertSee('Sin sanciones vigentes');
        }
    }

    public function test_a_reader_cannot_open_another_reader_status(): void
    {
        $reader = $this->userWithRole('lector');
        $other = $this->userWithRole('lector');

        $this->actingAs($reader)
            ->get('/readers/'.$other->id.'/status')
            ->assertForbidden();
    }

    public function test_staff_can_open_a_reader_status_from_the_reader_file(): void
    {
        $reader = $this->userWithRole('lector');

        foreach (['bibliotecario', 'director'] as $roleKey) {
            $staff = $this->userWithRole($roleKey);

            $this->actingAs($staff)
                ->get('/readers/'.$reader->id.'/status')
                ->assertOk()
                ->assertSee('Estado del lector')
                ->assertSee($reader->nombre_completo);
        }
    }

    public function test_un_lector_solo_ve_sus_propias_sanciones_y_lecturas(): void
    {
        $reader = $this->userWithRole('lector');
        $other = $this->userWithRole('lector');

        $incident = Incidencia::factory()->sancionada()->create(['lector_id' => $reader->id]);
        $sanction = Sancion::factory()->paraIncidencia($incident)->create([
            'conducta_instantanea' => 'Deterioro del ejemplar asignado',
        ]);
        $permission = Permiso::query()->where('codigo', 'consultar_catalogo')->firstOrFail();
        $sanction->permisos()->attach($permission->id);

        $libro = Libro::factory()->create(['titulo' => 'Obra exclusiva del lector']);
        $ejemplar = Ejemplar::factory()->create(['libro_id' => $libro->id]);
        Lectura::factory()->create([
            'lector_id' => $reader->id,
            'ejemplar_id' => $ejemplar->id,
        ]);

        $otherIncidencia = Incidencia::factory()->sancionada()->create(['lector_id' => $other->id]);
        Sancion::factory()->paraIncidencia($otherIncidencia)->create([
            'conducta_instantanea' => 'Sanción que no debe aparecer',
        ]);

        $this->actingAs($reader)
            ->get('/my-status')
            ->assertOk()
            ->assertSee('Deterioro del ejemplar asignado')
            ->assertSee('Obra exclusiva del lector')
            ->assertSee('Consultar el catálogo bibliográfico.')
            ->assertDontSee('Sanción que no debe aparecer')
            ->assertDontSee($other->nombre_completo);

        $this->actingAs($other)
            ->get('/my-status')
            ->assertOk()
            ->assertSee('Sanción que no debe aparecer')
            ->assertDontSee('Deterioro del ejemplar asignado')
            ->assertDontSee('Obra exclusiva del lector');
    }

    public function test_a_temporary_suspension_shows_its_expiry_and_restrictions(): void
    {
        $reader = $this->userWithRole('lector');
        $incident = Incidencia::factory()->sancionada()->create(['lector_id' => $reader->id]);
        $sanction = Sancion::factory()->paraIncidencia($incident)->create([
            'conducta_instantanea' => 'Conducta grave',
            'medida_instantanea' => ReglaSancion::MEDIDA_SUSPENSION_TEMPORAL,
            'vence_en' => now()->addDays(15),
            'dias_duracion_instantanea' => 15,
        ]);

        $permission = Permiso::query()->where('codigo', 'consultar_disponibilidad')->firstOrFail();
        $sanction->permisos()->attach($permission->id);

        $this->actingAs($reader)
            ->get('/my-status')
            ->assertOk()
            ->assertSee('Suspensión temporal')
            ->assertSee('hasta '.now()->addDays(15)->format('d/m/Y'))
            ->assertSee('Consultar la disponibilidad de ejemplares.');
    }

    public function test_the_last_five_finalized_readings_are_shown(): void
    {
        $reader = $this->userWithRole('lector');

        foreach (range(1, 6) as $index) {
            $libro = Libro::factory()->create(['titulo' => 'Obra histórica '.$index]);
            $ejemplar = Ejemplar::factory()->create(['libro_id' => $libro->id]);
            Lectura::factory()->finalizada()->create([
                'lector_id' => $reader->id,
                'ejemplar_id' => $ejemplar->id,
                'finalizada_en' => now()->subDays($index),
            ]);
        }

        $this->actingAs($reader)
            ->get('/my-status')
            ->assertOk()
            ->assertSee('Obra histórica 1')
            ->assertSee('Obra histórica 5')
            ->assertDontSee('Obra histórica 6');
    }

    public function test_a_disabled_account_is_clearly_marked(): void
    {
        $reader = $this->userWithRole('lector');
        $reader->forceFill(['estado' => Usuario::ESTADO_DESHABILITADA])->save();

        $this->actingAs($reader)
            ->get('/my-status')
            ->assertOk()
            ->assertSee('Cuenta DESHABILITADA');
    }

    public function test_the_sidebar_and_dropdown_link_to_my_status(): void
    {
        $reader = $this->userWithRole('lector');

        $this->actingAs($reader)
            ->get('/inicio')
            ->assertOk()
            ->assertSee('Mi estado')
            ->assertSee(route('my-status'), false);
    }
}
