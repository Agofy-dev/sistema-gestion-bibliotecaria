<?php

declare(strict_types=1);

namespace Tests\Feature\Legacy;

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
 * F7-T1 · El modelo de ubicación física (`locations`/`book_cases`) se retiró.
 */
class PhysicalLocationRemovalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->seed(PermissionSeeder::class);
        $this->seed(RolePermissionSeeder::class);
    }

    private function director(): User
    {
        return User::factory()->create([
            'role_id' => Role::byKey('director')->id,
        ]);
    }

    public function test_locations_and_book_cases_tables_do_not_exist(): void
    {
        $this->assertFalse(Schema::hasTable('locations'));
        $this->assertFalse(Schema::hasTable('book_cases'));
    }

    public function test_legacy_routes_are_not_registered(): void
    {
        $this->assertFalse(Route::has('locations.index'));
        $this->assertFalse(Route::has('locations.create'));
        $this->assertFalse(Route::has('book-cases.index'));
        $this->assertFalse(Route::has('book-cases.create'));
    }

    public function test_locations_and_book_cases_return_not_found(): void
    {
        $this->actingAs($this->director())
            ->get('/locations')
            ->assertNotFound();

        $this->actingAs($this->director())
            ->get('/book-cases')
            ->assertNotFound();
    }

    public function test_sidebar_has_no_infrastructure_accordion(): void
    {
        $response = $this->actingAs($this->director())->get('/dashboard');

        $response->assertOk();
        $response->assertDontSee('Infraestructura');
        $response->assertDontSee('Ubicaciones');
        $response->assertDontSee('Estantes');
    }
}
