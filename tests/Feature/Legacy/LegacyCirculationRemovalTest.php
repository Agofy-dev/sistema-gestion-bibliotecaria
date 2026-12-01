<?php

declare(strict_types=1);

namespace Tests\Feature\Legacy;

use App\Models\Libro;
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
 * F7-T2 · El modelo de préstamo circulante quedó fuera del sistema.
 */
class LegacyCirculationRemovalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolSeeder::class);
        $this->seed(PermisoSeeder::class);
        $this->seed(RolPermisoSeeder::class);
    }

    private function director(): Usuario
    {
        return Usuario::factory()->create([
            'rol_id' => Rol::porClave('director')->id,
        ]);
    }

    public function test_legacy_tables_do_not_exist(): void
    {
        foreach ([
            'legacy_fines',
            'fines',
            'legacy_transaction_details',
            'transaction_details',
            'legacy_transactions',
            'transactions',
            'legacy_loans',
            'loans',
            'legacy_reservations',
            'reservations',
        ] as $table) {
            $this->assertFalse(Schema::hasTable($table), "La tabla {$table} no debe existir.");
        }
    }

    public function test_legacy_models_services_and_resources_were_removed(): void
    {
        foreach ([
            'Models/Loan.php',
            'Models/Reservation.php',
            'Models/Transaction.php',
            'Models/TransactionDetail.php',
            'Models/RolePermission.php',
            'Http/Resources/BookResource.php',
            'Http/Resources/UserResource.php',
            'Services/LoanService.php',
            'Console/Commands/MigrateLegacyReadings.php',
            'Console/Commands/AuditLegacyDonations.php',
        ] as $file) {
            $this->assertFileDoesNotExist(app_path($file));
        }
    }

    public function test_legacy_relations_were_removed_from_models(): void
    {
        foreach (['loans', 'reservations', 'transactions'] as $relation) {
            $this->assertFalse(method_exists(Usuario::class, $relation));
        }

        foreach (['loans', 'reservations'] as $relation) {
            $this->assertFalse(method_exists(Libro::class, $relation));
        }
    }

    public function test_legacy_routes_return_not_found(): void
    {
        $director = $this->director();

        foreach (['/loans', '/reservations', '/transactions', '/fines'] as $route) {
            $this->actingAs($director)->get($route)->assertNotFound();
        }

        $this->assertFalse(Route::has('loans.index'));
        $this->assertFalse(Route::has('reservations.index'));
        $this->assertFalse(Route::has('transactions.index'));
        $this->assertFalse(Route::has('fines.index'));
    }
}
