<?php

declare(strict_types=1);

namespace Tests\Feature\Sanciones;

use App\Models\Incidencia;
use App\Models\Permiso;
use App\Models\Rol;
use App\Models\Sancion;
use App\Models\ReglaSancion;
use App\Models\Usuario;
use Database\Seeders\PermisoSeeder;
use Database\Seeders\RolPermisoSeeder;
use Database\Seeders\RolSeeder;
use Database\Seeders\ReglaSancionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * F5-T6 · Reglas de sanción: solo Director y solo permisos de Lector (RF-21).
 */
class ReglaSancionControllerTest extends TestCase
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

    private function permissionId(string $name): int
    {
        return Permiso::query()->where('codigo', $name)->value('id');
    }

    /**
     * @param array<string, mixed> $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'conducta' => 'Hablar en voz alta en la sala',
            'gravedad' => ReglaSancion::GRAVEDAD_BAJA,
            'tipo_medida' => ReglaSancion::MEDIDA_AMONESTACION,
            'dias_duracion' => null,
            'permisos' => [],
        ], $overrides);
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/reglas-sancion')->assertRedirect('/login');
        $this->post('/reglas-sancion', [])->assertRedirect('/login');
    }

    public function test_bibliotecario_and_lector_cannot_administrar_reglas_sancion(): void
    {
        foreach (['bibliotecario', 'lector'] as $roleKey) {
            $user = $this->userWithRole($roleKey);

            $this->actingAs($user)->get('/reglas-sancion')->assertForbidden();
            $this->actingAs($user)->get('/reglas-sancion/crear')->assertForbidden();
            $this->actingAs($user)->post('/reglas-sancion', $this->payload())->assertForbidden();
        }

        $this->assertSame(5, ReglaSancion::count());
    }

    public function test_el_director_crea_una_regla_con_permisos_de_lector(): void
    {
        $director = $this->userWithRole('director');
        $permissionId = $this->permissionId('leer_en_sala');

        $response = $this->actingAs($director)->post('/reglas-sancion', $this->payload([
            'conducta' => 'Suspensión por reincidencia',
            'gravedad' => ReglaSancion::GRAVEDAD_ALTA,
            'tipo_medida' => ReglaSancion::MEDIDA_SUSPENSION_TEMPORAL,
            'dias_duracion' => 30,
            'permisos' => [$permissionId],
        ]));

        $rule = ReglaSancion::query()->where('conducta', 'Suspensión por reincidencia')->firstOrFail();

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('reglas-sancion.listar'));

        $this->assertTrue($rule->activa);
        $this->assertSame(30, $rule->dias_duracion);
        $this->assertSame(['leer_en_sala'], $rule->permisos->pluck('codigo')->all());
    }

    public function test_the_duration_is_required_for_temporary_suspension(): void
    {
        $director = $this->userWithRole('director');

        $this->actingAs($director)->post('/reglas-sancion', $this->payload([
            'tipo_medida' => ReglaSancion::MEDIDA_SUSPENSION_TEMPORAL,
            'dias_duracion' => null,
        ]))->assertSessionHasErrors('dias_duracion');

        $this->assertSame(5, ReglaSancion::count());
    }

    public function test_the_severity_must_be_a_valid_domain_value(): void
    {
        $director = $this->userWithRole('director');

        $this->actingAs($director)->post('/reglas-sancion', $this->payload([
            'gravedad' => 'CRITICO',
        ]))->assertSessionHasErrors('gravedad');

        $this->assertSame(5, ReglaSancion::count());
    }

    public function test_the_measure_type_must_be_a_valid_domain_value(): void
    {
        $director = $this->userWithRole('director');

        $this->actingAs($director)->post('/reglas-sancion', $this->payload([
            'tipo_medida' => 'EXPULSION',
        ]))->assertSessionHasErrors('tipo_medida');

        $this->assertSame(5, ReglaSancion::count());
    }

    public function test_la_duracion_se_descarta_para_otras_medidas(): void
    {
        $director = $this->userWithRole('director');

        $this->actingAs($director)->post('/reglas-sancion', $this->payload([
            'conducta' => 'Amonestación sin duración',
            'tipo_medida' => ReglaSancion::MEDIDA_AMONESTACION,
            'dias_duracion' => 10,
        ]))->assertSessionHasNoErrors();

        $rule = ReglaSancion::query()->where('conducta', 'Amonestación sin duración')->firstOrFail();
        $this->assertNull($rule->dias_duracion);
    }

    public function test_a_staff_permission_cannot_be_restricted(): void
    {
        $director = $this->userWithRole('director');

        $this->actingAs($director)->post('/reglas-sancion', $this->payload([
            'permisos' => [$this->permissionId('gestionar_libros')],
        ]))->assertSessionHasErrors('permisos.0');

        $this->assertSame(5, ReglaSancion::count());
    }

    public function test_the_director_sees_index_create_and_edit_views(): void
    {
        $director = $this->userWithRole('director');
        $rule = ReglaSancion::query()->where('activa', true)->firstOrFail();

        $this->actingAs($director)->get('/reglas-sancion')
            ->assertOk()
            ->assertSee('Reglas de sanción');

        $this->actingAs($director)->get('/reglas-sancion/crear')
            ->assertOk()
            ->assertSee('Registrar regla de sanción')
            ->assertSee('Lectura en sala');

        $this->actingAs($director)->get(route('reglas-sancion.editar', $rule))
            ->assertOk()
            ->assertSee('Editar regla de sanción');
    }

    public function test_editar_desactiva_una_regla_con_sanciones_sin_borrarla(): void
    {
        $director = $this->userWithRole('director');
        $rule = ReglaSancion::factory()->create(['conducta' => 'Conducta con antecedentes']);

        Sancion::factory()->desdeRegla($rule)->create([
            'incidencia_id' => Incidencia::factory()->sancionada()->create()->id,
        ]);

        $this->assertFalse(Route::has('reglas-sancion.eliminar'));

        $this->actingAs($director)->put(route('reglas-sancion.actualizar', $rule), $this->payload([
            'conducta' => 'Conducta con antecedentes',
            'activa' => 0,
        ]))->assertSessionHasNoErrors()->assertRedirect(route('reglas-sancion.listar'));

        $rule->refresh();

        $this->assertFalse($rule->activa);
        $this->assertSame(1, $rule->sanciones()->count());
        $this->assertSame(6, ReglaSancion::query()->count());
    }

    public function test_the_index_filters_by_severity(): void
    {
        $director = $this->userWithRole('director');

        $response = $this->actingAs($director)->get('/reglas-sancion?gravedad=ALTO');

        $response->assertOk();
        $response->assertSee('Reincidencia en daños');
        $response->assertSee('Sustraer un ejemplar');
        $response->assertDontSee('Uso indebido de la sala');
    }
}
