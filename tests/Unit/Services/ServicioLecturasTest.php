<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Exceptions\ExcepcionReglaNegocio;
use App\Models\Ejemplar;
use App\Models\Permiso;
use App\Models\Lectura;
use App\Models\Rol;
use App\Models\Usuario;
use App\Services\ServicioLecturas;
use Database\Seeders\PermisoSeeder;
use Database\Seeders\RolPermisoSeeder;
use Database\Seeders\RolSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class ServicioLecturasTest extends TestCase
{
    use RefreshDatabase;

    private ServicioLecturas $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolSeeder::class);
        $this->seed(PermisoSeeder::class);
        $this->seed(RolPermisoSeeder::class);

        $this->service = app(ServicioLecturas::class);
    }

    private function userWithRole(string $roleKey): Usuario
    {
        return Usuario::factory()->create([
            'rol_id' => Rol::porClave($roleKey)->id,
        ]);
    }

    public function test_register_creates_an_active_reading(): void
    {
        $reader = $this->userWithRole('lector');
        $librarian = $this->userWithRole('bibliotecario');
        $ejemplar = Ejemplar::factory()->create();

        $reading = $this->service->registrar($reader, $ejemplar, $librarian);

        $this->assertDatabaseHas('lecturas', [
            'id' => $reading->id,
            'lector_id' => $reader->id,
            'ejemplar_id' => $ejemplar->id,
            'registrado_por_id' => $librarian->id,
            'finalizada_en' => null,
        ]);
        $this->assertNotNull($reading->iniciada_en);
        $this->assertTrue($reading->estaActiva());
    }

    public function test_a_reader_can_hold_three_active_readings(): void
    {
        $reader = $this->userWithRole('lector');
        $librarian = $this->userWithRole('bibliotecario');

        foreach ([1, 2, 3] as $sequence) {
            $this->service->registrar($reader, Ejemplar::factory()->create(), $librarian);
        }

        $this->assertSame(3, Lectura::activas()->where('lector_id', $reader->id)->count());
    }

    public function test_a_fourth_active_reading_is_blocked_with_the_front_five_alert(): void
    {
        $reader = $this->userWithRole('lector');
        $librarian = $this->userWithRole('bibliotecario');

        foreach ([1, 2, 3] as $sequence) {
            $this->service->registrar($reader, Ejemplar::factory()->create(), $librarian);
        }

        try {
            $this->service->registrar($reader, Ejemplar::factory()->create(), $librarian);
            $this->fail('Se esperaba el bloqueo de la cuarta lectura activa.');
        } catch (ExcepcionReglaNegocio $exception) {
            $this->assertSame('lector_id', $exception->campo);
            $this->assertSame(
                'Estimado lector, ha alcanzado el máximo de 3 lecturas activas. Para solicitar otro libro, debe devolver al menos uno.',
                $exception->getMessage()
            );
        }

        $this->assertSame(3, Lectura::count());
    }

    public function test_a_copy_cannot_have_two_active_readings(): void
    {
        $ejemplar = Ejemplar::factory()->create();
        $librarian = $this->userWithRole('bibliotecario');

        $this->service->registrar($this->userWithRole('lector'), $ejemplar, $librarian);

        try {
            $this->service->registrar($this->userWithRole('lector'), $ejemplar, $librarian);
            $this->fail('Se esperaba una violación de RN-02 por ejemplar.');
        } catch (ExcepcionReglaNegocio $exception) {
            $this->assertSame('ejemplar_id', $exception->campo);
        }

        $this->assertSame(1, Lectura::count());
    }

    public function test_a_disabled_reader_is_rejected(): void
    {
        $reader = $this->userWithRole('lector');
        $reader->forceFill(['estado' => Usuario::ESTADO_DESHABILITADA])->save();

        $this->expectException(ExcepcionReglaNegocio::class);

        try {
            $this->service->registrar($reader, Ejemplar::factory()->create(), $this->userWithRole('bibliotecario'));
        } catch (ExcepcionReglaNegocio $exception) {
            $this->assertSame('lector_id', $exception->campo);
            $this->assertStringContainsString('deshabilitada', $exception->getMessage());

            throw $exception;
        }
    }

    public function test_a_reader_without_leer_en_sala_permission_is_rejected(): void
    {
        $role = Rol::porClave('lector');
        $role->permisos()->sync(Permiso::where('codigo', 'consultar_catalogo')->pluck('id'));

        $reader = Usuario::factory()->create(['rol_id' => $role->id]);

        try {
            $this->service->registrar($reader, Ejemplar::factory()->create(), $this->userWithRole('bibliotecario'));
            $this->fail('Se esperaba el rechazo por falta de leer_en_sala.');
        } catch (ExcepcionReglaNegocio $exception) {
            $this->assertSame('lector_id', $exception->campo);
        }
    }

    public function test_a_non_operational_copy_is_rejected(): void
    {
        $ejemplar = Ejemplar::factory()->perdido()->create();

        try {
            $this->service->registrar($this->userWithRole('lector'), $ejemplar, $this->userWithRole('bibliotecario'));
            $this->fail('Se esperaba el rechazo del ejemplar perdido.');
        } catch (ExcepcionReglaNegocio $exception) {
            $this->assertSame('ejemplar_id', $exception->campo);
        }
    }

    public function test_a_librarian_cannot_register_a_restricted_copy(): void
    {
        $ejemplar = Ejemplar::factory()->restringido()->create();

        $this->expectException(HttpException::class);

        $this->service->registrar($this->userWithRole('lector'), $ejemplar, $this->userWithRole('bibliotecario'));
    }

    public function test_only_the_director_registers_a_restricted_copy_and_it_is_audited(): void
    {
        $director = $this->userWithRole('director');
        $reader = $this->userWithRole('lector');
        $ejemplar = Ejemplar::factory()->restringido()->create();

        $reading = $this->service->registrar($reader, $ejemplar, $director);

        $this->assertSame($director->id, $reading->registrado_por_id);
        $this->assertDatabaseHas('activity_log', [
            'subject_type' => Lectura::class,
            'subject_id' => $reading->id,
            'causer_id' => $director->id,
        ]);
    }

    public function test_an_ordinary_reading_is_not_audited_as_restricted(): void
    {
        $reading = $this->service->registrar(
            $this->userWithRole('lector'),
            Ejemplar::factory()->create(),
            $this->userWithRole('bibliotecario')
        );

        $this->assertDatabaseMissing('activity_log', [
            'subject_type' => Lectura::class,
            'subject_id' => $reading->id,
        ]);
    }
}
