<?php

declare(strict_types=1);

namespace Tests\Feature\Reportes;

use App\Models\Incidencia;
use App\Models\Lectura;
use App\Models\Rol;
use App\Models\Usuario;
use Database\Seeders\PermisoSeeder;
use Database\Seeders\RolPermisoSeeder;
use Database\Seeders\RolSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * F8 · CU-19: historial de solo lectura, solo Director.
 */
class HistorialControllerTest extends TestCase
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

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/historial')->assertRedirect('/login');
        $this->post('/historial/exportar', [])->assertRedirect('/login');
    }

    public function test_bibliotecario_and_lector_cannot_access_history(): void
    {
        foreach (['bibliotecario', 'lector'] as $roleKey) {
            $user = $this->userWithRole($roleKey);

            $this->actingAs($user)->get('/historial')->assertForbidden();
            $this->actingAs($user)->post('/historial/exportar', [
                'categoria' => 'actividad',
                'formato' => 'pdf',
            ])->assertForbidden();
        }
    }

    public function test_the_director_sees_the_history_screen(): void
    {
        $director = $this->userWithRole('director');

        $this->actingAs($director)
            ->get('/historial')
            ->assertOk()
            ->assertSee('Historial')
            ->assertSee('Actividad administrativa')
            ->assertSee('Solo lectura')
            ->assertSee('Filtrar');
    }

    public function test_a_role_change_appears_in_the_history(): void
    {
        $director = $this->userWithRole('director');
        $user = Usuario::factory()->create();
        $user->update(['rol_id' => Rol::porClave('director')->id]);

        $this->assertDatabaseHas('activity_log', [
            'subject_type' => Usuario::class,
            'subject_id' => $user->id,
        ]);

        $this->actingAs($director)
            ->get('/historial?categoria=actividad&entidad=Usuario')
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
            ->get('/historial?categoria=actividad')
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

        $first = $this->actingAs($director)->get('/historial?categoria=actividad&evento=updated');
        $first->assertOk();

        $paginator = $first->viewData('entradas');
        $this->assertSame(25, $paginator->total());
        $this->assertCount(20, $paginator->items());

        $second = $this->actingAs($director)->get('/historial?categoria=actividad&evento=updated&page=2');
        $second->assertOk();
        $this->assertCount(5, $second->viewData('entradas')->items());
    }

    public function test_domain_categories_and_user_filters_work(): void
    {
        $director = $this->userWithRole('director');
        $reader = Usuario::factory()->create();
        $reading = Lectura::factory()->finalizada()->create([
            'lector_id' => $reader->id,
            'finalizada_en' => now()->subDay(),
        ]);
        Incidencia::factory()->create(['lector_id' => $reader->id]);

        $this->actingAs($director)
            ->get('/historial?categoria=lecturas&usuario='.$reader->id)
            ->assertOk()
            ->assertSee('Lectura #'.$reading->id.' finalizada')
            ->assertSee($reader->nombre_completo);

        $this->actingAs($director)
            ->get('/historial?categoria=lecturas&usuario='.$reader->id.'&desde='.now()->toDateString())
            ->assertOk()
            ->assertSee('Sin registros históricos');
    }

    public function test_event_and_date_filters_work(): void
    {
        $director = $this->userWithRole('director');

        activity()->event('exportacion')->log('Exportación visible');
        activity()->event('updated')->log('Modificación oculta');

        $this->actingAs($director)
            ->get('/historial?categoria=actividad&evento=exportacion')
            ->assertOk()
            ->assertSee('Exportación visible')
            ->assertDontSee('Modificación oculta');

        $this->actingAs($director)
            ->get('/historial?categoria=actividad&desde='.now()->addDay()->toDateString())
            ->assertOk()
            ->assertSee('Sin registros históricos');
    }

    public function test_an_invalid_date_range_is_rejected(): void
    {
        $director = $this->userWithRole('director');

        $this->actingAs($director)
            ->get('/historial?desde=2026-11-30&hasta=2026-11-01')
            ->assertRedirect()
            ->assertSessionHasErrors('hasta');
    }

    public function test_the_director_exports_the_history_and_it_is_logged(): void
    {
        $director = $this->userWithRole('director');
        activity()->causedBy($director)->event('exportacion')->log('Evento exportable');

        $response = $this->actingAs($director)->post('/historial/exportar', [
            'categoria' => 'actividad',
            'formato' => 'pdf',
        ]);

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');

        $path = $response->baseResponse->getFile()->getPathname();
        $this->assertFileExists($path);
        $this->assertSame('%PDF', substr((string) file_get_contents($path, length: 4), 0, 4));
        @unlink($path);

        $this->assertDatabaseHas('activity_log', [
            'log_name' => 'historial',
            'event' => 'exportacion',
            'causer_id' => $director->id,
        ]);
    }

    public function test_the_history_exports_in_excel(): void
    {
        $director = $this->userWithRole('director');
        activity()->causedBy($director)->event('exportacion')->log('Evento exportable');

        $response = $this->actingAs($director)->post('/historial/exportar', [
            'categoria' => 'actividad',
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
