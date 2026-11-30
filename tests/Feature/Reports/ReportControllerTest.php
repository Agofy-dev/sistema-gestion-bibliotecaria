<?php

declare(strict_types=1);

namespace Tests\Feature\Reports;

use App\Models\BookCopy;
use App\Models\Donation;
use App\Models\Incident;
use App\Models\Reading;
use App\Models\Role;
use App\Models\Sanction;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

/**
 * F6-T2 · CU-18 por HTTP: solo Director, filtros validados y descarga.
 */
class ReportControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->seed(PermissionSeeder::class);
        $this->seed(RolePermissionSeeder::class);
    }

    private function userWithRole(string $roleKey): User
    {
        return User::factory()->create([
            'role_id' => Role::byKey($roleKey)->id,
        ]);
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/reports')->assertRedirect('/login');
        $this->post('/reports/export', [])->assertRedirect('/login');
    }

    public function test_bibliotecario_and_lector_cannot_access_reports(): void
    {
        foreach (['bibliotecario', 'lector'] as $roleKey) {
            $user = $this->userWithRole($roleKey);

            $this->actingAs($user)->get('/reports')->assertForbidden();
            $this->actingAs($user)->post('/reports/export', [
                'tipo' => 'readings',
                'formato' => 'pdf',
            ])->assertForbidden();
        }
    }

    public function test_the_director_sees_the_report_selector(): void
    {
        $director = $this->userWithRole('director');

        $this->actingAs($director)
            ->get('/reports')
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
        Reading::factory()->finalized()->create();

        $response = $this->actingAs($director)->post('/reports/export', [
            'tipo' => 'readings',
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
        Reading::factory()->finalized()->create();

        $response = $this->actingAs($director)->post('/reports/export', [
            'tipo' => 'readings',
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
        $reader = User::factory()->create();
        $copy = BookCopy::factory()->create();

        Reading::factory()->finalized()->create([
            'reader_user_id' => $reader->id,
            'book_copy_id' => $copy->id,
        ]);
        Donation::factory()->accepted()->create();
        Sanction::factory()->create([
            'incident_id' => Incident::factory()->sanctioned()->create(['reader_user_id' => $reader->id])->id,
        ]);

        $formats = [
            'pdf' => ['application/pdf', '%PDF', 'pdf'],
            'excel' => [
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'PK',
                'xlsx',
            ],
        ];

        foreach (['readings', 'inventory', 'donations', 'sanctions'] as $tipo) {
            foreach ($formats as $formato => [$mime, $signature, $extension]) {
                $response = $this->actingAs($director)->post('/reports/export', [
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
        Reading::factory()->count(3)->finalized()->create();

        $response = $this->actingAs($director)->post('/reports/export', [
            'tipo' => 'readings',
            'formato' => 'pdf',
        ]);

        $response->assertOk();
        @unlink($response->baseResponse->getFile()->getPathname());

        $activity = Activity::query()
            ->where('log_name', 'reports')
            ->where('event', 'export')
            ->firstOrFail();

        $this->assertSame($director->id, $activity->causer_id);
        $this->assertSame('readings', $activity->properties['tipo']);
        $this->assertSame('pdf', $activity->properties['formato']);
        $this->assertSame([], (array) $activity->properties['filtros']);
    }

    public function test_an_invalid_date_range_returns_422(): void
    {
        $director = $this->userWithRole('director');

        $this->actingAs($director)
            ->post('/reports/export', [
                'tipo' => 'readings',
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
            ->post('/reports/export', [
                'tipo' => 'readings',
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
            ->post('/reports/export', ['tipo' => 'loans', 'formato' => 'pdf'])
            ->assertRedirect()
            ->assertSessionHasErrors('tipo');

        $this->actingAs($director)
            ->post('/reports/export', ['tipo' => 'readings', 'formato' => 'csv'])
            ->assertRedirect()
            ->assertSessionHasErrors('formato');
    }

    public function test_filters_are_applied_to_the_exported_data(): void
    {
        $director = $this->userWithRole('director');
        $reader = User::factory()->create();

        Reading::factory()->finalized()->create([
            'reader_user_id' => $reader->id,
            'started_at' => now()->subDays(2),
        ]);
        Reading::factory()->finalized()->create([
            'started_at' => now()->subDays(40),
        ]);

        $response = $this->actingAs($director)->post('/reports/export', [
            'tipo' => 'readings',
            'formato' => 'pdf',
            'desde' => now()->subWeek()->toDateString(),
            'entidad' => $reader->id,
        ]);

        $response->assertOk();
        @unlink($response->baseResponse->getFile()->getPathname());

        $activity = Activity::query()
            ->where('log_name', 'reports')
            ->where('event', 'export')
            ->firstOrFail();

        $this->assertSame($reader->id, (int) $activity->properties['filtros']['entidad']);
        $this->assertSame(now()->subWeek()->toDateString(), $activity->properties['filtros']['desde']);
    }
}
