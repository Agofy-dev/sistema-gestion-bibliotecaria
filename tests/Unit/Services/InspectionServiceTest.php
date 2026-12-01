<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Exceptions\ExcepcionReglaNegocio;
use App\Models\BookCopy;
use App\Models\Inspection;
use App\Models\Reading;
use App\Models\Role;
use App\Models\User;
use App\Services\InspectionService;
use App\Services\ReadingService;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Activitylog\Models\Activity;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class InspectionServiceTest extends TestCase
{
    use RefreshDatabase;

    private InspectionService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->seed(PermissionSeeder::class);
        $this->seed(RolePermissionSeeder::class);

        $this->service = app(InspectionService::class);
    }

    private function userWithRole(string $roleKey): User
    {
        return User::factory()->create([
            'rol_id' => Role::byKey($roleKey)->id,
        ]);
    }

    private function activeReading(): Reading
    {
        return Reading::factory()->create();
    }

    public function test_inspect_creates_the_inspection_and_seals_the_reading(): void
    {
        $reading = $this->activeReading();
        $inspector = $this->userWithRole('bibliotecario');

        $inspection = $this->service->inspect(
            $reading,
            $inspector,
            Inspection::RESULT_BUENAS_CONDICIONES,
            'Sin novedades.'
        );

        $reading->refresh();

        $this->assertTrue($reading->finalizada_en->equalTo($inspection->inspeccionada_en));
        $this->assertFalse($reading->isActive());
        $this->assertDatabaseHas('inspecciones', [
            'id' => $inspection->id,
            'lectura_id' => $reading->id,
            'inspeccionado_por_id' => $inspector->id,
            'corrige_inspeccion_id' => null,
        ]);
    }

    public function test_a_finalized_reading_cannot_be_inspected_again(): void
    {
        $reading = $this->activeReading();
        $inspector = $this->userWithRole('bibliotecario');

        $this->service->inspect($reading, $inspector, Inspection::RESULT_BUENAS_CONDICIONES, null);

        $this->expectException(ExcepcionReglaNegocio::class);

        $this->service->inspect($reading->refresh(), $inspector, Inspection::RESULT_CON_DANOS, null);
    }

    public function test_reading_service_finalize_delegates_to_the_inspection(): void
    {
        $reading = $this->activeReading();
        $actor = $this->userWithRole('bibliotecario');

        $finalized = app(ReadingService::class)->finalize($reading, $actor, [
            'resultado' => Inspection::RESULT_CON_DANOS,
            'observaciones' => 'Marca de humedad.',
        ]);

        $this->assertFalse($finalized->isActive());
        $this->assertNotNull($finalized->finalizada_en);
        $this->assertSame(1, $finalized->inspections()->count());
        $this->assertSame(Inspection::RESULT_CON_DANOS, $finalized->inspections()->first()->resultado);
    }

    public function test_a_failed_inspection_does_not_finalize_the_reading(): void
    {
        $reading = $this->activeReading();
        $actor = $this->userWithRole('bibliotecario');

        try {
            app(ReadingService::class)->finalize($reading, $actor, ['resultado' => 'REGULAR']);
            $this->fail('Se esperaba el rechazo del resultado inválido.');
        } catch (ExcepcionReglaNegocio $exception) {
            $this->assertSame('resultado', $exception->campo);
        }

        $reading->refresh();

        $this->assertTrue($reading->isActive());
        $this->assertNull($reading->finalizada_en);
        $this->assertSame(0, $reading->inspections()->count());
    }

    public function test_correct_adds_a_correction_of_the_same_reading_and_keeps_it_finalized(): void
    {
        $reading = $this->activeReading();
        $inspector = $this->userWithRole('bibliotecario');

        $original = $this->service->inspect($reading, $inspector, Inspection::RESULT_CON_DANOS, 'Daño detectado.');
        $reading->refresh();
        $finalizedAt = $reading->finalizada_en;

        $correction = $this->service->correct($original, $inspector, Inspection::RESULT_BUENAS_CONDICIONES, 'Se verificó mejor.');

        $reading->refresh();

        $this->assertSame($reading->id, $correction->lectura_id);
        $this->assertSame($original->id, $correction->corrige_inspeccion_id);
        $this->assertTrue($reading->finalizada_en->equalTo($finalizedAt));
        $this->assertSame(2, $reading->inspections()->count());
    }

    public function test_an_inspection_can_only_be_corrected_once(): void
    {
        $reading = $this->activeReading();
        $inspector = $this->userWithRole('bibliotecario');
        $original = $this->service->inspect($reading, $inspector, Inspection::RESULT_CON_DANOS, null);

        $this->service->correct($original, $inspector, Inspection::RESULT_BUENAS_CONDICIONES, null);

        $this->expectException(ExcepcionReglaNegocio::class);

        $this->service->correct($original->refresh(), $inspector, Inspection::RESULT_CON_DANOS, null);
    }

    public function test_a_correction_cannot_be_corrected(): void
    {
        $reading = $this->activeReading();
        $inspector = $this->userWithRole('bibliotecario');
        $original = $this->service->inspect($reading, $inspector, Inspection::RESULT_CON_DANOS, null);
        $correction = $this->service->correct($original, $inspector, Inspection::RESULT_BUENAS_CONDICIONES, null);

        $this->expectException(ExcepcionReglaNegocio::class);

        $this->service->correct($correction->refresh(), $inspector, Inspection::RESULT_BUENAS_CONDICIONES, null);
    }

    public function test_an_invalid_result_is_rejected(): void
    {
        $this->expectException(ExcepcionReglaNegocio::class);

        $this->service->inspect($this->activeReading(), $this->userWithRole('bibliotecario'), 'REGULAR', null);
    }

    public function test_a_librarian_cannot_inspect_a_restricted_copy(): void
    {
        $reading = Reading::factory()
            ->forCopy(BookCopy::factory()->restricted()->create())
            ->create();

        $this->expectException(HttpException::class);

        $this->service->inspect($reading, $this->userWithRole('bibliotecario'), Inspection::RESULT_BUENAS_CONDICIONES, null);
    }

    public function test_the_director_can_inspect_a_restricted_copy(): void
    {
        $reading = Reading::factory()
            ->forCopy(BookCopy::factory()->restricted()->create())
            ->create();

        $inspection = $this->service->inspect(
            $reading,
            $this->userWithRole('director'),
            Inspection::RESULT_CON_DANOS,
            'Desgaste en el lomo.'
        );

        $this->assertSame(Inspection::RESULT_CON_DANOS, $inspection->resultado);
        $this->assertFalse($reading->refresh()->isActive());
    }

    public function test_inspection_is_audited(): void
    {
        $reading = $this->activeReading();
        $inspector = $this->userWithRole('bibliotecario');

        $inspection = $this->service->inspect($reading, $inspector, Inspection::RESULT_BUENAS_CONDICIONES, null);

        $activity = Activity::query()
            ->where('subject_type', Reading::class)
            ->where('subject_id', $reading->id)
            ->latest('id')
            ->first();

        $this->assertNotNull($activity);
        $this->assertSame($inspector->id, $activity->causer_id);
        $this->assertSame($inspection->id, $activity->properties['inspection_id']);
    }
}
