<?php

namespace Tests\Feature\Catalogo;

use App\Models\Donacion;
use App\Models\Ejemplar;
use App\Models\Libro;
use App\Models\Lectura;
use App\Models\Rol;
use App\Models\Usuario;
use Database\Seeders\PermisoSeeder;
use Database\Seeders\RolPermisoSeeder;
use Database\Seeders\RolSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EjemplarControllerTest extends TestCase
{
    use RefreshDatabase;

    private function createUserWithRole(string $roleKey): Usuario
    {
        $this->seed(RolSeeder::class);
        $this->seed(PermisoSeeder::class);
        $this->seed(RolPermisoSeeder::class);

        return Usuario::factory()->create([
            'rol_id' => Rol::porClave($roleKey)->id,
        ]);
    }

    public function test_invitados_son_redirigidos_al_login(): void
    {
        $this->get('/ejemplares')->assertRedirect('/login');
    }

    public function test_lector_no_puede_acceder_al_modulo(): void
    {
        $lector = $this->createUserWithRole('lector');

        $this->actingAs($lector)
            ->get('/ejemplares')
            ->assertForbidden();

        $this->actingAs($lector)
            ->post('/ejemplares', [
                'libro_id' => 1,
                'cota' => 'BC-9999',
                'estado_operativo' => Ejemplar::ESTADO_ACTIVO,
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('ejemplares', 0);
    }

    public function test_bibliotecario_puede_ver_el_listado_de_ejemplares(): void
    {
        Ejemplar::factory()->count(3)->create();
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->get('/ejemplares')
            ->assertOk()
            ->assertSee('Gestión de Ejemplares');
    }

    public function test_director_puede_crear_un_ejemplar(): void
    {
        $libro = Libro::factory()->create();
        $superAdmin = $this->createUserWithRole('super_admin');

        $response = $this->actingAs($superAdmin)
            ->post('/ejemplares', [
                'libro_id' => $libro->id,
                'cota' => 'BC-0001',
                'estado_operativo' => Ejemplar::ESTADO_ACTIVO,
                'es_restringido' => 1,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/ejemplares')
            ->assertSessionHas('success', 'Ejemplar creado exitosamente.');

        $this->assertDatabaseHas('ejemplares', [
            'cota' => 'BC-0001',
            'estado_operativo' => Ejemplar::ESTADO_ACTIVO,
            'es_restringido' => true,
        ]);
    }

    public function test_bibliotecario_puede_crear_un_ejemplar(): void
    {
        $libro = Libro::factory()->create();
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->post('/ejemplares', [
                'libro_id' => $libro->id,
                'cota' => 'BC-BIB-1',
                'estado_operativo' => Ejemplar::ESTADO_ACTIVO,
            ])
            ->assertRedirect('/ejemplares')
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('ejemplares', ['cota' => 'BC-BIB-1']);
    }

    public function test_campos_obligatorios_al_crear(): void
    {
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->post('/ejemplares', [])
            ->assertSessionHasErrors(['libro_id', 'cota', 'estado_operativo']);

        $this->assertDatabaseCount('ejemplares', 0);
    }

    public function test_estado_operativo_debe_ser_valido(): void
    {
        $libro = Libro::factory()->create();
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->post('/ejemplares', [
                'libro_id' => $libro->id,
                'cota' => 'BC-9999',
                'estado_operativo' => 'EXTRAVIADO',
            ])
            ->assertSessionHasErrors('estado_operativo');
    }

    public function test_cota_debe_ser_unico(): void
    {
        Ejemplar::factory()->create(['cota' => 'BC-0001']);
        $admin = $this->createUserWithRole('admin');
        $libro = Libro::factory()->create();

        $this->actingAs($admin)
            ->post('/ejemplares', [
                'libro_id' => $libro->id,
                'cota' => 'BC-0001',
                'estado_operativo' => Ejemplar::ESTADO_ACTIVO,
            ])
            ->assertSessionHasErrors('cota');
    }

    public function test_cota_puede_reutilizarse_tras_eliminacion_logica(): void
    {
        Ejemplar::factory()->create(['cota' => 'BC-0002'])->delete();
        $admin = $this->createUserWithRole('admin');
        $libro = Libro::factory()->create();

        $this->actingAs($admin)
            ->post('/ejemplares', [
                'libro_id' => $libro->id,
                'cota' => 'BC-0002',
                'estado_operativo' => Ejemplar::ESTADO_ACTIVO,
            ])
            ->assertRedirect('/ejemplares')
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('ejemplares', ['cota' => 'BC-0002', 'deleted_at' => null]);
    }

    public function test_bibliotecario_puede_actualizar_un_ejemplar(): void
    {
        $ejemplar = Ejemplar::factory()->create();
        $admin = $this->createUserWithRole('admin');

        $response = $this->actingAs($admin)
            ->put("/ejemplares/{$ejemplar->id}", [
                'libro_id' => $ejemplar->libro_id,
                'cota' => $ejemplar->cota,
                'estado_operativo' => Ejemplar::ESTADO_PERDIDO,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/ejemplares')
            ->assertSessionHas('success', 'Ejemplar actualizado correctamente.');

        $ejemplar->refresh();

        $this->assertSame(Ejemplar::ESTADO_PERDIDO, $ejemplar->estado_operativo);
        $this->assertFalse($ejemplar->es_restringido);
    }

    public function test_bibliotecario_no_puede_marcar_un_ejemplar_como_restringido(): void
    {
        $ejemplar = Ejemplar::factory()->create();
        $admin = $this->createUserWithRole('bibliotecario');

        $this->actingAs($admin)
            ->put("/ejemplares/{$ejemplar->id}", [
                'libro_id' => $ejemplar->libro_id,
                'cota' => $ejemplar->cota,
                'estado_operativo' => Ejemplar::ESTADO_ACTIVO,
                'es_restringido' => 1,
            ])
            ->assertSessionHasErrors('es_restringido');

        $this->assertFalse($ejemplar->refresh()->es_restringido);
    }

    public function test_bibliotecario_no_puede_conservar_un_ejemplar_restringido(): void
    {
        $ejemplar = Ejemplar::factory()->restringido()->create();
        $admin = $this->createUserWithRole('bibliotecario');

        $this->actingAs($admin)
            ->put("/ejemplares/{$ejemplar->id}", [
                'libro_id' => $ejemplar->libro_id,
                'cota' => $ejemplar->cota,
                'estado_operativo' => Ejemplar::ESTADO_ACTIVO,
            ])
            ->assertSessionHasErrors('es_restringido');

        $this->assertTrue($ejemplar->refresh()->es_restringido);
    }

    public function test_director_puede_restringir_y_desrestringir_un_ejemplar(): void
    {
        $ejemplar = Ejemplar::factory()->create();
        $director = $this->createUserWithRole('director');

        $this->actingAs($director)
            ->patch("/ejemplares/{$ejemplar->id}/restriccion", ['es_restringido' => 1])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertTrue($ejemplar->refresh()->es_restringido);
        $this->assertDatabaseHas('activity_log', [
            'subject_type' => Ejemplar::class,
            'subject_id' => $ejemplar->id,
            'event' => 'updated',
        ]);

        $this->actingAs($director)
            ->patch("/ejemplares/{$ejemplar->id}/restriccion", ['es_restringido' => 0])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertFalse($ejemplar->refresh()->es_restringido);
    }

    public function test_bibliotecario_no_puede_cambiar_la_restriccion(): void
    {
        $ejemplar = Ejemplar::factory()->create();
        $admin = $this->createUserWithRole('bibliotecario');

        $this->actingAs($admin)
            ->patch("/ejemplares/{$ejemplar->id}/restriccion", ['es_restringido' => 1])
            ->assertForbidden();

        $this->assertFalse($ejemplar->refresh()->es_restringido);
    }

    public function test_bibliotecario_puede_ver_un_ejemplar(): void
    {
        $ejemplar = Ejemplar::factory()->create(['cota' => 'BC-Visible']);
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->get("/ejemplares/{$ejemplar->id}")
            ->assertOk()
            ->assertSee('BC-Visible')
            ->assertSee(Ejemplar::ESTADO_ACTIVO);
    }

    public function test_detalle_devuelve_404_para_ejemplar_eliminado(): void
    {
        $ejemplar = Ejemplar::factory()->create();
        $ejemplar->delete();
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->get("/ejemplares/{$ejemplar->id}")
            ->assertNotFound();
    }

    public function test_listado_soporta_filtro_de_busqueda(): void
    {
        $bookA = Libro::factory()->create(['titulo' => 'Libro Buscable']);
        $bookB = Libro::factory()->create(['titulo' => 'Otro Libro']);
        Ejemplar::factory()->create(['libro_id' => $bookA->id, 'cota' => 'BC-Search-1']);
        Ejemplar::factory()->create(['libro_id' => $bookB->id, 'cota' => 'BC-Search-2']);
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->get('/ejemplares?search=Buscable')
            ->assertOk()
            ->assertSee('BC-Search-1')
            ->assertDontSee('BC-Search-2');
    }

    public function test_listado_filtra_por_estado_operativo_y_restriccion(): void
    {
        Ejemplar::factory()->create(['cota' => 'BC-ACT', 'estado_operativo' => Ejemplar::ESTADO_ACTIVO]);
        Ejemplar::factory()->create(['cota' => 'BC-LOST', 'estado_operativo' => Ejemplar::ESTADO_PERDIDO]);
        Ejemplar::factory()->restringido()->create(['cota' => 'BC-RES', 'estado_operativo' => Ejemplar::ESTADO_ACTIVO]);
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->get('/ejemplares?estado_operativo='.Ejemplar::ESTADO_PERDIDO)
            ->assertOk()
            ->assertSee('BC-LOST')
            ->assertDontSee('BC-ACT');

        $this->actingAs($admin)
            ->get('/ejemplares?es_restringido=1')
            ->assertOk()
            ->assertSee('BC-RES')
            ->assertDontSee('BC-ACT');
    }

    public function test_listado_pagina_quince_registros_por_pagina(): void
    {
        Ejemplar::factory()->count(16)->create();
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->get('/ejemplares')
            ->assertOk()
            ->assertViewHas('ejemplares', function ($paginator) {
                return $paginator->perPage() === 15 && $paginator->total() === 16;
            });
    }

    public function test_actualizar_devuelve_422_si_el_ejemplar_tiene_lectura_activa(): void
    {
        $ejemplar = Ejemplar::factory()->create();
        Lectura::factory()->paraEjemplar($ejemplar)->create();
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->put("/ejemplares/{$ejemplar->id}", [
                'libro_id' => $ejemplar->libro_id,
                'cota' => $ejemplar->cota,
                'estado_operativo' => Ejemplar::ESTADO_ACTIVO,
            ])
            ->assertStatus(422);
    }

    public function test_eliminar_devuelve_422_si_el_ejemplar_tiene_lectura_activa(): void
    {
        $ejemplar = Ejemplar::factory()->create();
        Lectura::factory()->paraEjemplar($ejemplar)->create();
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->delete("/ejemplares/{$ejemplar->id}")
            ->assertStatus(422);

        $this->assertDatabaseHas('ejemplares', ['id' => $ejemplar->id, 'deleted_at' => null]);
    }

    public function test_actualizar_permitido_si_la_lectura_esta_finalizada(): void
    {
        $ejemplar = Ejemplar::factory()->create();
        Lectura::factory()->paraEjemplar($ejemplar)->finalizada()->create();
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->put("/ejemplares/{$ejemplar->id}", [
                'libro_id' => $ejemplar->libro_id,
                'cota' => $ejemplar->cota,
                'estado_operativo' => Ejemplar::ESTADO_DE_BAJA,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/ejemplares');
    }

    public function test_bibliotecario_puede_eliminar_ejemplar_logicamente(): void
    {
        $ejemplar = Ejemplar::factory()->create();
        $superAdmin = $this->createUserWithRole('super_admin');

        $response = $this->actingAs($superAdmin)
            ->delete("/ejemplares/{$ejemplar->id}");

        $response
            ->assertRedirect('/ejemplares')
            ->assertSessionHas('success', 'Ejemplar eliminado correctamente.');

        $this->assertSoftDeleted($ejemplar);
    }

    public function test_listado_valida_la_busqueda(): void
    {
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->get('/ejemplares?search='.str_repeat('a', 256))
            ->assertSessionHasErrors('search');
    }

    public function test_ejemplar_puede_vincularse_a_donacion_bibliografica_aceptada(): void
    {
        $libro = Libro::factory()->create();
        $donacion = Donacion::factory()->aceptada()->create();
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->post('/ejemplares', [
                'libro_id' => $libro->id,
                'donacion_id' => $donacion->id,
                'cota' => 'DON-COPY-001',
                'estado_operativo' => Ejemplar::ESTADO_ACTIVO,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/ejemplares');

        $this->assertDatabaseHas('ejemplares', [
            'cota' => 'DON-COPY-001',
            'donacion_id' => $donacion->id,
        ]);
    }

    public function test_ejemplar_no_puede_vincular_donacion_no_bibliografica(): void
    {
        $libro = Libro::factory()->create();
        $donacion = Donacion::factory()->aceptada()->create([
            'tipo_donacion' => Donacion::TIPO_ARTICULOS,
        ]);
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->post('/ejemplares', [
                'libro_id' => $libro->id,
                'donacion_id' => $donacion->id,
                'cota' => 'DON-COPY-002',
                'estado_operativo' => Ejemplar::ESTADO_ACTIVO,
            ])
            ->assertSessionHasErrors('donacion_id');

        $this->assertDatabaseMissing('ejemplares', ['cota' => 'DON-COPY-002']);
    }

    public function test_ejemplar_no_puede_vincular_donacion_no_aceptada(): void
    {
        $libro = Libro::factory()->create();
        $received = Donacion::factory()->create();
        $rejected = Donacion::factory()->rechazada()->create();
        $admin = $this->createUserWithRole('admin');

        foreach ([$received, $rejected] as $donacion) {
            $this->actingAs($admin)
                ->post('/ejemplares', [
                    'libro_id' => $libro->id,
                    'donacion_id' => $donacion->id,
                    'cota' => 'DON-COPY-'.$donacion->id,
                    'estado_operativo' => Ejemplar::ESTADO_ACTIVO,
                ])
                ->assertSessionHasErrors('donacion_id');
        }

        $this->assertDatabaseCount('ejemplares', 0);
    }

    public function test_ejemplar_no_puede_vincular_donacion_desconocida(): void
    {
        $libro = Libro::factory()->create();
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->post('/ejemplares', [
                'libro_id' => $libro->id,
                'donacion_id' => 999999,
                'cota' => 'DON-COPY-003',
                'estado_operativo' => Ejemplar::ESTADO_ACTIVO,
            ])
            ->assertSessionHasErrors('donacion_id');
    }

    public function test_ejemplar_puede_actualizar_y_quitar_su_donacion(): void
    {
        $libro = Libro::factory()->create();
        $donacion = Donacion::factory()->aceptada()->create();
        $ejemplar = Ejemplar::factory()->create(['libro_id' => $libro->id]);
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->put("/ejemplares/{$ejemplar->id}", [
                'libro_id' => $libro->id,
                'donacion_id' => $donacion->id,
                'cota' => $ejemplar->cota,
                'estado_operativo' => Ejemplar::ESTADO_ACTIVO,
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame($donacion->id, $ejemplar->refresh()->donacion_id);

        $this->actingAs($admin)
            ->put("/ejemplares/{$ejemplar->id}", [
                'libro_id' => $libro->id,
                'donacion_id' => null,
                'cota' => $ejemplar->cota,
                'estado_operativo' => Ejemplar::ESTADO_ACTIVO,
            ])
            ->assertSessionHasNoErrors();

        $this->assertNull($ejemplar->refresh()->donacion_id);
    }

    public function test_detalle_muestra_la_procedencia_de_la_donacion(): void
    {
        $donacion = Donacion::factory()->aceptada()->create([
            'descripcion' => 'Donación visible en ficha',
        ]);
        $ejemplar = Ejemplar::factory()->desdeDonacion($donacion)->create();
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->get("/ejemplares/{$ejemplar->id}")
            ->assertOk()
            ->assertSee('Donación #'.$donacion->id)
            ->assertSee($donacion->donante->nombre);
    }
}
