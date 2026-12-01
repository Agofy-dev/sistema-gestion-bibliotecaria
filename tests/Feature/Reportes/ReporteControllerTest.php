<?php

declare(strict_types=1);

namespace Tests\Feature\Reportes;

use App\Models\Ejemplar;
use App\Models\Donacion;
use App\Models\Incidencia;
use App\Models\Lectura;
use App\Models\Rol;
use App\Models\Sancion;
use App\Models\Usuario;
use Database\Seeders\PermisoSeeder;
use Database\Seeders\RolPermisoSeeder;
use Database\Seeders\RolSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

/**
 * F8 · CU-18 por HTTP: solo Director, filtros validados y descarga.
 */
class ReporteControllerTest extends TestCase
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
        $this->get('/reportes')->assertRedirect('/login');
        $this->post('/reportes/exportar', [])->assertRedirect('/login');
    }

    public function test_bibliotecario_and_lector_cannot_access_reports(): void
    {
        foreach (['bibliotecario', 'lector'] as $roleKey) {
            $user = $this->userWithRole($roleKey);

            $this->actingAs($user)->get('/reportes')->assertForbidden();
            $this->actingAs($user)->post('/reportes/exportar', [
                'tipo' => 'lecturas',
                'formato' => 'pdf',
            ])->assertForbidden();
        }
    }

    public function test_the_director_sees_the_report_selector(): void
    {
        $director = $this->userWithRole('director');

        $this->actingAs($director)
            ->get('/reportes')
            ->assertOk()
            ->assertSee('Reportes')
            ->assertSee('Lecturas en sala')
            ->assertSee('Estado del acervo')
            ->assertSee('Donaciones')
            ->assertSee('Sanciones')
            ->assertSee('Generar y descargar');
    }

    public function test_the_director_downloads_a_pdf(): void
    {
        $director = $this->userWithRole('director');
        Lectura::factory()->finalizada()->create();

        $response = $this->actingAs($director)->post('/reportes/exportar', [
            'tipo' => 'lecturas',
            'formato' => 'pdf',
        ]);

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');

        $filename = (string) $response->baseResponse->headers->get('content-disposition');
        $this->assertStringContainsString('.pdf', $filename);

        $path = $response->baseResponse->getFile()->getPathname();
        $this->assertFileExists($path);
        $this->assertSame('%PDF', substr((string) file_get_contents($path, length: 4), 0, 4));

        @unlink($path);
    }

    public function test_the_director_downloads_an_excel_file(): void
    {
        $director = $this->userWithRole('director');
        Lectura::factory()->finalizada()->create();

        $response = $this->actingAs($director)->post('/reportes/exportar', [
            'tipo' => 'lecturas',
            'formato' => 'excel',
        ]);

        $response->assertOk();
        $response->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $filename = (string) $response->baseResponse->headers->get('content-disposition');
        $this->assertStringContainsString('.xlsx', $filename);

        $path = $response->baseResponse->getFile()->getPathname();
        $this->assertFileExists($path);
        $this->assertSame('PK', substr((string) file_get_contents($path, length: 2), 0, 2));

        @unlink($path);
    }

    public function test_the_four_report_types_export_in_pdf_and_excel(): void
    {
        $director = $this->userWithRole('director');
        $reader = Usuario::factory()->create();
        $ejemplar = Ejemplar::factory()->create();

        Lectura::factory()->finalizada()->create([
            'lector_id' => $reader->id,
            'ejemplar_id' => $ejemplar->id,
        ]);
        Donacion::factory()->aceptada()->create();
        Sancion::factory()->create([
            'incidencia_id' => Incidencia::factory()->sancionada()->create(['lector_id' => $reader->id])->id,
        ]);

        $formats = [
            'pdf' => ['application/pdf', '%PDF', 'pdf'],
            'excel' => [
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'PK',
                'xlsx',
            ],
        ];

        foreach (['lecturas', 'inventario', 'donaciones', 'sanciones'] as $tipo) {
            foreach ($formats as $formato => [$mime, $signature, $extension]) {
                $response = $this->actingAs($director)->post('/reportes/exportar', [
                    'tipo' => $tipo,
                    'formato' => $formato,
                ]);

                $response->assertOk();
                $response->assertHeader('content-type', $mime);

                $path = $response->baseResponse->getFile()->getPathname();
                $this->assertFileExists($path, "El reporte {$tipo}/{$formato} no se generó.");
                $this->assertSame($signature, substr((string) file_get_contents($path, length: strlen($signature)), 0, strlen($signature)));

                $filename = (string) $response->baseResponse->headers->get('content-disposition');
                $this->assertStringContainsString('.'.$extension, $filename);

                @unlink($path);
            }
        }
    }

    public function test_empty_filters_export_the_complete_report_and_log_the_export(): void
    {
        $director = $this->userWithRole('director');
        Lectura::factory()->count(3)->finalizada()->create();

        $response = $this->actingAs($director)->post('/reportes/exportar', [
            'tipo' => 'lecturas',
            'formato' => 'pdf',
        ]);

        $response->assertOk();
        @unlink($response->baseResponse->getFile()->getPathname());

        $activity = Activity::query()
            ->where('log_name', 'reportes')
            ->where('event', 'exportacion')
            ->firstOrFail();

        $this->assertSame($director->id, $activity->causer_id);
        $this->assertSame('lecturas', $activity->properties['tipo']);
        $this->assertSame('pdf', $activity->properties['formato']);
        $this->assertSame([], (array) $activity->properties['filtros']);
    }

    public function test_an_invalid_date_range_returns_422(): void
    {
        $director = $this->userWithRole('director');

        $this->actingAs($director)
            ->post('/reportes/exportar', [
                'tipo' => 'lecturas',
                'formato' => 'pdf',
                'desde' => '2026-11-30',
                'hasta' => '2026-11-01',
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('hasta');
    }

    public function test_a_status_from_another_domain_returns_422(): void
    {
        $director = $this->userWithRole('director');

        $this->actingAs($director)
            ->post('/reportes/exportar', [
                'tipo' => 'lecturas',
                'formato' => 'pdf',
                'estado' => 'ACEPTADA',
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('estado');
    }

    public function test_an_unknown_type_or_format_returns_422(): void
    {
        $director = $this->userWithRole('director');

        $this->actingAs($director)
            ->post('/reportes/exportar', ['tipo' => 'prestamos', 'formato' => 'pdf'])
            ->assertRedirect()
            ->assertSessionHasErrors('tipo');

        $this->actingAs($director)
            ->post('/reportes/exportar', ['tipo' => 'lecturas', 'formato' => 'csv'])
            ->assertRedirect()
            ->assertSessionHasErrors('formato');
    }

    public function test_filters_are_applied_to_the_exported_data(): void
    {
        $director = $this->userWithRole('director');
        $reader = Usuario::factory()->create();

        Lectura::factory()->finalizada()->create([
            'lector_id' => $reader->id,
            'iniciada_en' => now()->subDays(2),
        ]);
        Lectura::factory()->finalizada()->create([
            'iniciada_en' => now()->subDays(40),
        ]);

        $response = $this->actingAs($director)->post('/reportes/exportar', [
            'tipo' => 'lecturas',
            'formato' => 'pdf',
            'desde' => now()->subWeek()->toDateString(),
            'entidad' => $reader->id,
        ]);

        $response->assertOk();
        @unlink($response->baseResponse->getFile()->getPathname());

        $activity = Activity::query()
            ->where('log_name', 'reportes')
            ->where('event', 'exportacion')
            ->firstOrFail();

        $this->assertSame($reader->id, (int) $activity->properties['filtros']['entidad']);
        $this->assertSame(now()->subWeek()->toDateString(), $activity->properties['filtros']['desde']);
    }
}
