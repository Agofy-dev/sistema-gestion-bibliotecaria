<?php

declare(strict_types=1);

namespace Tests\Feature\Sanctions;

use App\Models\BookCopy;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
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
        $this->actingAs($this->userWithRole('director'))->get('/dashboard')
            ->assertOk()
            ->assertSee('Sanciones')
            ->assertSee(route('sanctions.index'), false);
    }

    public function test_a_book_copy_still_works_without_the_legacy_fine_relation(): void
    {
        $copy = BookCopy::factory()->create();

        $this->assertNotNull($copy->fresh());
        $this->assertFileDoesNotExist(app_path('Models/Loan.php'));
    }
}
