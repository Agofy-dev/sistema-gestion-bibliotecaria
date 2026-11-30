<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\BookCopy;
use App\Models\Permission;
use App\Models\Reading;
use App\Models\Role;
use App\Models\User;
use App\Services\ReadingService;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class ReadingServiceTest extends TestCase
{
    use RefreshDatabase;

    private ReadingService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->seed(PermissionSeeder::class);
        $this->seed(RolePermissionSeeder::class);

        $this->service = app(ReadingService::class);
    }

    private function userWithRole(string $roleKey): User
    {
        return User::factory()->create([
            'rol_id' => Role::byKey($roleKey)->id,
        ]);
    }

    public function test_register_creates_an_active_reading(): void
    {
        $reader = $this->userWithRole('lector');
        $librarian = $this->userWithRole('bibliotecario');
        $copy = BookCopy::factory()->create();

        $reading = $this->service->register($reader, $copy, $librarian);

        $this->assertDatabaseHas('lecturas', [
            'id' => $reading->id,
            'lector_id' => $reader->id,
            'ejemplar_id' => $copy->id,
            'registrado_por_id' => $librarian->id,
            'finalizada_en' => null,
        ]);
        $this->assertNotNull($reading->iniciada_en);
        $this->assertTrue($reading->isActive());
    }

    public function test_a_reader_cannot_have_two_active_readings(): void
    {
        $reader = $this->userWithRole('lector');
        $librarian = $this->userWithRole('bibliotecario');

        $this->service->register($reader, BookCopy::factory()->create(), $librarian);

        try {
            $this->service->register($reader, BookCopy::factory()->create(), $librarian);
            $this->fail('Se esperaba una violación de RN-02.');
        } catch (BusinessRuleException $exception) {
            $this->assertSame('lector_id', $exception->field);
        }

        $this->assertSame(1, Reading::count());
    }

    public function test_a_copy_cannot_have_two_active_readings(): void
    {
        $copy = BookCopy::factory()->create();
        $librarian = $this->userWithRole('bibliotecario');

        $this->service->register($this->userWithRole('lector'), $copy, $librarian);

        try {
            $this->service->register($this->userWithRole('lector'), $copy, $librarian);
            $this->fail('Se esperaba una violación de RN-02 por ejemplar.');
        } catch (BusinessRuleException $exception) {
            $this->assertSame('ejemplar_id', $exception->field);
        }

        $this->assertSame(1, Reading::count());
    }

    public function test_a_disabled_reader_is_rejected(): void
    {
        $reader = $this->userWithRole('lector');
        $reader->forceFill(['estado' => User::STATUS_DESHABILITADA])->save();

        $this->expectException(BusinessRuleException::class);

        try {
            $this->service->register($reader, BookCopy::factory()->create(), $this->userWithRole('bibliotecario'));
        } catch (BusinessRuleException $exception) {
            $this->assertSame('lector_id', $exception->field);
            $this->assertStringContainsString('deshabilitada', $exception->getMessage());

            throw $exception;
        }
    }

    public function test_a_reader_without_read_in_room_permission_is_rejected(): void
    {
        $role = Role::byKey('lector');
        $role->permissions()->sync(Permission::where('codigo', 'consult_catalog')->pluck('id'));

        $reader = User::factory()->create(['rol_id' => $role->id]);

        try {
            $this->service->register($reader, BookCopy::factory()->create(), $this->userWithRole('bibliotecario'));
            $this->fail('Se esperaba el rechazo por falta de read_in_room.');
        } catch (BusinessRuleException $exception) {
            $this->assertSame('lector_id', $exception->field);
        }
    }

    public function test_a_non_operational_copy_is_rejected(): void
    {
        $copy = BookCopy::factory()->lost()->create();

        try {
            $this->service->register($this->userWithRole('lector'), $copy, $this->userWithRole('bibliotecario'));
            $this->fail('Se esperaba el rechazo del ejemplar perdido.');
        } catch (BusinessRuleException $exception) {
            $this->assertSame('ejemplar_id', $exception->field);
        }
    }

    public function test_a_librarian_cannot_register_a_restricted_copy(): void
    {
        $copy = BookCopy::factory()->restricted()->create();

        $this->expectException(HttpException::class);

        $this->service->register($this->userWithRole('lector'), $copy, $this->userWithRole('bibliotecario'));
    }

    public function test_only_the_director_registers_a_restricted_copy_and_it_is_audited(): void
    {
        $director = $this->userWithRole('director');
        $reader = $this->userWithRole('lector');
        $copy = BookCopy::factory()->restricted()->create();

        $reading = $this->service->register($reader, $copy, $director);

        $this->assertSame($director->id, $reading->registrado_por_id);
        $this->assertDatabaseHas('activity_log', [
            'subject_type' => Reading::class,
            'subject_id' => $reading->id,
            'causer_id' => $director->id,
        ]);
    }

    public function test_an_ordinary_reading_is_not_audited_as_restricted(): void
    {
        $reading = $this->service->register(
            $this->userWithRole('lector'),
            BookCopy::factory()->create(),
            $this->userWithRole('bibliotecario')
        );

        $this->assertDatabaseMissing('activity_log', [
            'subject_type' => Reading::class,
            'subject_id' => $reading->id,
        ]);
    }
}
