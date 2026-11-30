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
 * F5-T9 · `fines` archivada como `legacy_fines` y módulo retirado (RF-20).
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

    public function test_the_legacy_table_exists_and_the_old_one_does_not(): void
    {
        $this->assertTrue(Schema::hasTable('legacy_fines'));
        $this->assertFalse(Schema::hasTable('fines'));

        foreach (['id', 'user_id', 'motivo', 'monto', 'pagada', 'fecha_pago'] as $column) {
            $this->assertTrue(
                Schema::hasColumn('legacy_fines', $column),
                "La tabla archivada debe conservar la columna {$column}."
            );
        }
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
        $this->assertFalse(method_exists(\App\Models\Loan::class, 'fines'));
    }
}
