<?php

declare(strict_types=1);

namespace Tests\Feature\Reports;

use App\Models\Incident;
use App\Models\Reading;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * F6-T3 · CU-19: historial de solo lectura, solo Director.
 */
class HistoryControllerTest extends TestCase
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
        $this->get('/history')->assertRedirect('/login');
        $this->post('/history/export', [])->assertRedirect('/login');
    }

    public function test_bibliotecario_and_lector_cannot_access_history(): void
    {
        foreach (['bibliotecario', 'lector'] as $roleKey) {
            $user = $this->userWithRole($roleKey);

            $this->actingAs($user)->get('/history')->assertForbidden();
            $this->actingAs($user)->post('/history/export', [
                'categoria' => 'activity',
                'formato' => 'pdf',
            ])->assertForbidden();
        }
    }

    public function test_the_director_sees_the_history_screen(): void
    {
        $director = $this->userWithRole('director');

        $this->actingAs($director)
            ->get('/history')
            ->assertOk()
            ->assertSee('Historial')
            ->assertSee('Actividad administrativa')
            ->assertSee('Solo lectura')
            ->assertSee('Filtrar');
    }

    public function test_a_role_change_appears_in_the_history(): void
    {
        $director = $this->userWithRole('director');
        $user = User::factory()->create();
        $user->update(['role_id' => Role::byKey('director')->id]);

        $this->assertDatabaseHas('activity_log', [
            'subject_type' => User::class,
            'subject_id' => $user->id,
        ]);

        $this->actingAs($director)
            ->get('/history?categoria=activity&entidad=User')
            ->assertOk()
            ->assertSee('Modificación')
            ->assertSee('Rol');
    }

    public function test_sensitive_fields_are_never_shown(): void
    {
        $director = $this->userWithRole('director');

        activity()
            ->causedBy($director)
            ->useLog('security')
            ->event('updated')
            ->withProperties([
                'attributes' => [
                    'password' => 'super-secret-value',
                    'email' => 'visible@example.test',
                ],
                'old' => [
                    'password' => 'old-secret-value',
                ],
            ])
            ->log('Prueba de datos sensibles');

        $this->actingAs($director)
            ->get('/history?categoria=activity')
            ->assertOk()
            ->assertSee('visible@example.test')
            ->assertSee('Correo')
            ->assertDontSee('super-secret-value')
            ->assertDontSee('old-secret-value');
    }

    public function test_history_is_paginated(): void
    {
        $director = $this->userWithRole('director');

        foreach (range(1, 25) as $index) {
            activity()->event('updated')->log('Evento histórico '.$index);
        }

        $first = $this->actingAs($director)->get('/history?categoria=activity&evento=updated');
        $first->assertOk();

        $paginator = $first->viewData('entries');
        $this->assertSame(25, $paginator->total());
        $this->assertCount(20, $paginator->items());

        $second = $this->actingAs($director)->get('/history?categoria=activity&evento=updated&page=2');
        $second->assertOk();
        $this->assertCount(5, $second->viewData('entries')->items());
    }

    public function test_domain_categories_and_user_filters_work(): void
    {
        $director = $this->userWithRole('director');
        $reader = User::factory()->create();
        $reading = Reading::factory()->finalized()->create([
            'reader_user_id' => $reader->id,
            'finalized_at' => now()->subDay(),
        ]);
        Incident::factory()->create(['reader_user_id' => $reader->id]);

        $this->actingAs($director)
            ->get('/history?categoria=readings&usuario='.$reader->id)
            ->assertOk()
            ->assertSee('Lectura #'.$reading->id.' finalizada')
            ->assertSee($reader->full_name);

        $this->actingAs($director)
            ->get('/history?categoria=readings&usuario='.$reader->id.'&desde='.now()->toDateString())
            ->assertOk()
            ->assertSee('Sin registros históricos');
    }

    public function test_event_and_date_filters_work(): void
    {
        $director = $this->userWithRole('director');

        activity()->event('export')->log('Exportación visible');
        activity()->event('updated')->log('Modificación oculta');

        $this->actingAs($director)
            ->get('/history?categoria=activity&evento=export')
            ->assertOk()
            ->assertSee('Exportación visible')
            ->assertDontSee('Modificación oculta');

        $this->actingAs($director)
            ->get('/history?categoria=activity&desde='.now()->addDay()->toDateString())
            ->assertOk()
            ->assertSee('Sin registros históricos');
    }

    public function test_an_invalid_date_range_is_rejected(): void
    {
        $director = $this->userWithRole('director');

        $this->actingAs($director)
            ->get('/history?desde=2026-11-30&hasta=2026-11-01')
            ->assertRedirect()
            ->assertSessionHasErrors('hasta');
    }

    public function test_the_director_exports_the_history_and_it_is_logged(): void
    {
        $director = $this->userWithRole('director');
        activity()->causedBy($director)->event('export')->log('Evento exportable');

        $response = $this->actingAs($director)->post('/history/export', [
            'categoria' => 'activity',
            'formato' => 'pdf',
        ]);

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');

        $path = $response->baseResponse->getFile()->getPathname();
        $this->assertFileExists($path);
        $this->assertSame('%PDF', substr((string) file_get_contents($path, length: 4), 0, 4));
        @unlink($path);

        $this->assertDatabaseHas('activity_log', [
            'log_name' => 'history',
            'event' => 'export',
            'causer_id' => $director->id,
        ]);
    }

    public function test_the_history_exports_in_excel(): void
    {
        $director = $this->userWithRole('director');
        activity()->causedBy($director)->event('export')->log('Evento exportable');

        $response = $this->actingAs($director)->post('/history/export', [
            'categoria' => 'activity',
            'formato' => 'excel',
        ]);

        $response->assertOk();
        $response->assertHeader(
            'content-type',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
        );

        $path = $response->baseResponse->getFile()->getPathname();
        $this->assertFileExists($path);
        $this->assertSame('PK', substr((string) file_get_contents($path, length: 2), 0, 2));
        @unlink($path);
    }
}
