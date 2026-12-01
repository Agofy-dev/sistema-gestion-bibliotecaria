<?php

declare(strict_types=1);

namespace Tests\Feature\Donantes;

use App\Models\Donante;
use App\Models\Rol;
use App\Models\Usuario;
use Database\Seeders\PermisoSeeder;
use Database\Seeders\RolPermisoSeeder;
use Database\Seeders\RolSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DonanteControllerTest extends TestCase
{
    use RefreshDatabase;

    private function crearUsuarioConRol(string $roleKey): Usuario
    {
        $this->seed(RolSeeder::class);
        $this->seed(PermisoSeeder::class);
        $this->seed(RolPermisoSeeder::class);

        return Usuario::factory()->create([
            'rol_id' => Rol::porClave($roleKey)->id,
        ]);
    }

    public function test_los_invitados_son_redirigidos_al_login(): void
    {
        $this->get('/donantes')->assertRedirect('/login');
    }

    public function test_el_lector_no_puede_acceder_al_modulo(): void
    {
        $lector = $this->crearUsuarioConRol('lector');

        $this->actingAs($lector)
            ->get('/donantes')
            ->assertForbidden();

        $this->actingAs($lector)
            ->post('/donantes', [
                'tipo_donante' => Donante::TIPO_PERSONA_NATURAL,
                'nombre' => 'Donante Inválido',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('donantes', 0);
    }

    public function test_el_admin_puede_ver_el_listado_de_donantes(): void
    {
        Donante::factory()->count(3)->create();
        $admin = $this->crearUsuarioConRol('admin');

        $this->actingAs($admin)
            ->get('/donantes')
            ->assertOk()
            ->assertSee('Gestión de Donantes');
    }

    public function test_el_super_admin_puede_crear_un_donante(): void
    {
        $superAdmin = $this->crearUsuarioConRol('super_admin');

        $response = $this->actingAs($superAdmin)
            ->post('/donantes', [
                'tipo_donante' => Donante::TIPO_PERSONA_JURIDICA,
                'nombre' => 'Fundación Biblioteca',
                'telefono' => '0412-555-0101',
                'correo' => 'contacto@fundacion.test',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/donantes')
            ->assertSessionHas('success', 'Donante creado exitosamente.');

        $this->assertDatabaseHas('donantes', [
            'tipo_donante' => Donante::TIPO_PERSONA_JURIDICA,
            'nombre' => 'Fundación Biblioteca',
            'telefono' => '0412-555-0101',
            'correo' => 'contacto@fundacion.test',
        ]);
    }

    public function test_el_nombre_y_el_tipo_son_obligatorios_al_crear(): void
    {
        $admin = $this->crearUsuarioConRol('admin');

        $this->actingAs($admin)
            ->post('/donantes', [])
            ->assertSessionHasErrors(['nombre', 'tipo_donante']);

        $this->assertDatabaseCount('donantes', 0);
    }

    public function test_el_tipo_de_donante_debe_ser_valido(): void
    {
        $admin = $this->crearUsuarioConRol('admin');

        $this->actingAs($admin)
            ->post('/donantes', [
                'tipo_donante' => 'EMPRESA',
                'nombre' => 'Donante con tipo inválido',
            ])
            ->assertSessionHasErrors('tipo_donante');
    }

    public function test_el_correo_debe_ser_valido_cuando_se_envia(): void
    {
        $admin = $this->crearUsuarioConRol('admin');

        $this->actingAs($admin)
            ->post('/donantes', [
                'tipo_donante' => Donante::TIPO_PERSONA_NATURAL,
                'nombre' => 'Donante con correo inválido',
                'correo' => 'no-es-un-correo',
            ])
            ->assertSessionHasErrors('correo');
    }

    public function test_el_admin_puede_actualizar_un_donante(): void
    {
        $donante = Donante::factory()->create([
            'tipo_donante' => Donante::TIPO_PERSONA_NATURAL,
            'telefono' => null,
            'correo' => null,
        ]);
        $admin = $this->crearUsuarioConRol('admin');

        $response = $this->actingAs($admin)
            ->put("/donantes/{$donante->id}", [
                'tipo_donante' => Donante::TIPO_PERSONA_JURIDICA,
                'nombre' => 'Donante Actualizado',
                'telefono' => '0424-111-2233',
                'correo' => 'nuevo@donante.test',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/donantes')
            ->assertSessionHas('success', 'Donante actualizado correctamente.');

        $donante->refresh();

        $this->assertSame('Donante Actualizado', $donante->nombre);
        $this->assertSame(Donante::TIPO_PERSONA_JURIDICA, $donante->tipo_donante);
        $this->assertSame('0424-111-2233', $donante->telefono);
        $this->assertSame('nuevo@donante.test', $donante->correo);
    }

    public function test_el_admin_puede_eliminar_un_donante_con_borrado_logico(): void
    {
        $donante = Donante::factory()->create();
        $superAdmin = $this->crearUsuarioConRol('super_admin');

        $response = $this->actingAs($superAdmin)
            ->delete("/donantes/{$donante->id}");

        $response
            ->assertRedirect('/donantes')
            ->assertSessionHas('success', 'Donante eliminado correctamente.');

        $this->assertSoftDeleted($donante);
    }

    public function test_el_admin_puede_ver_un_donante(): void
    {
        $donante = Donante::factory()->create([
            'nombre' => 'Donante Visible',
            'telefono' => '0416-000-1122',
            'correo' => 'visible@donante.test',
        ]);
        $admin = $this->crearUsuarioConRol('admin');

        $this->actingAs($admin)
            ->get("/donantes/{$donante->id}")
            ->assertOk()
            ->assertSee('Donante Visible')
            ->assertSee('0416-000-1122')
            ->assertSee('visible@donante.test');
    }

    public function test_el_detalle_devuelve_404_para_un_donante_eliminado_logicamente(): void
    {
        $donante = Donante::factory()->create();
        $donante->delete();
        $admin = $this->crearUsuarioConRol('admin');

        $this->actingAs($admin)
            ->get("/donantes/{$donante->id}")
            ->assertNotFound();
    }

    public function test_el_listado_permite_buscar(): void
    {
        Donante::factory()->create([
            'nombre' => 'Fundación Lectura',
            'correo' => 'lectura@fundacion.test',
        ]);
        Donante::factory()->create(['nombre' => 'Editorial Horizonte']);
        $admin = $this->crearUsuarioConRol('admin');

        $this->actingAs($admin)
            ->get('/donantes?search=fundación')
            ->assertOk()
            ->assertSee('Fundación Lectura')
            ->assertDontSee('Editorial Horizonte');
    }

    public function test_el_listado_permite_filtrar_por_tipo_de_donante(): void
    {
        Donante::factory()->juridica()->create(['nombre' => 'Fundación Jurídica']);
        Donante::factory()->natural()->create(['nombre' => 'Donante Natural']);
        $admin = $this->crearUsuarioConRol('admin');

        $this->actingAs($admin)
            ->get('/donantes?tipo_donante='.Donante::TIPO_PERSONA_JURIDICA)
            ->assertOk()
            ->assertSee('Fundación Jurídica')
            ->assertDontSee('Donante Natural');
    }

    public function test_el_listado_pagina_quince_registros_por_pagina(): void
    {
        Donante::factory()->count(16)->create();
        $admin = $this->crearUsuarioConRol('admin');

        $this->actingAs($admin)
            ->get('/donantes')
            ->assertOk()
            ->assertViewHas('donantes', function ($paginator) {
                return $paginator->perPage() === 15 && $paginator->total() === 16;
            });
    }

    public function test_el_listado_valida_la_busqueda(): void
    {
        $admin = $this->crearUsuarioConRol('admin');

        $this->actingAs($admin)
            ->get('/donantes?search='.str_repeat('a', 256))
            ->assertSessionHasErrors('search');
    }
}
