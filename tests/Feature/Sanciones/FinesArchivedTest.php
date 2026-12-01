<?php

declare(strict_types=1);

namespace Tests\Feature\Sanciones;

use App\Models\Ejemplar;
use App\Models\Rol;
use App\Models\Usuario;
use Database\Seeders\PermisoSeeder;
use Database\Seeders\RolPermisoSeeder;
use Database\Seeders\RolSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * F5-T9 archivó `fines` como `legacy_fines`; F7-T2 retiró el archivo junto con
 * el resto del modelo de préstamo (RF-20).
 */
class FinesArchivedTest extends TestCase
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

    public function test_the_legacy_fines_table_was_removed(): void
    {
        $this->assertFalse(Schema::hasTable('legacy_fines'));
        $this->assertFalse(Schema::hasTable('fines'));
    }

    public function test_the_fines_routes_no_longer_exist(): void
    {
        $this->assertFalse(Route::has('fines.index'));
        $this->assertFalse(Route::has('fines.create'));
        $this->assertFalse(Route::has('fines.store'));
        $this->assertFalse(Route::has('fines.pay'));
        $this->assertFalse(Route::has('fines.waive'));

        $this->actingAs($this->userWithRole('director'))->get('/fines')->assertNotFound();
    }

    public function test_the_fine_model_and_service_were_removed(): void
    {
        $this->assertFileDoesNotExist(app_path('Models/Fine.php'));
        $this->assertFileDoesNotExist(app_path('Http/Controllers/Circulation/FineController.php'));
        $this->assertFileDoesNotExist(app_path('Services/FineService.php'));
        $this->assertFileDoesNotExist(resource_path('views/fines'));
    }

    public function test_el_modulo_de_sanciones_sigue_accesible(): void
    {
        $this->actingAs($this->userWithRole('director'))->get('/sanciones')->assertOk();
        $this->actingAs($this->userWithRole('director'))->get('/incidencias')->assertOk();
    }

    public function test_el_inicio_enlaza_al_modulo_de_sanciones(): void
    {
        $this->actingAs($this->userWithRole('director'))->get('/inicio')
            ->assertOk()
            ->assertSee('Sanciones')
            ->assertSee(route('sanciones.listar'), false);
    }

    public function test_a_ejemplar_still_works_without_the_legacy_fine_relation(): void
    {
        $ejemplar = Ejemplar::factory()->create();

        $this->assertNotNull($ejemplar->fresh());
        $this->assertFileDoesNotExist(app_path('Models/Loan.php'));
    }
}
