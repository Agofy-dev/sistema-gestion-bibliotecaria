<?php

declare(strict_types=1);

namespace Tests\Feature\Sanctions;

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

    public function test_the_new_sanctions_module_is_still_reachable(): void
    {
        $this->actingAs($this->userWithRole('director'))->get('/sanctions')->assertOk();
        $this->actingAs($this->userWithRole('director'))->get('/incidents')->assertOk();
    }

    public function test_the_dashboard_links_to_the_new_sanctions_module(): void
    {
        $this->actingAs($this->userWithRole('director'))->get('/inicio')
            ->assertOk()
            ->assertSee('Sanciones')
            ->assertSee(route('sanctions.index'), false);
    }

    public function test_a_ejemplar_still_works_without_the_legacy_fine_relation(): void
    {
        $ejemplar = Ejemplar::factory()->create();

        $this->assertNotNull($ejemplar->fresh());
        $this->assertFileDoesNotExist(app_path('Models/Loan.php'));
    }
}
