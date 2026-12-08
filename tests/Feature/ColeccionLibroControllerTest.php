<?php

namespace Tests\Feature;

use App\Models\ColeccionLibro;
use App\Models\Libro;
use App\Models\Rol;
use App\Models\Usuario;
use Database\Seeders\PermisoSeeder;
use Database\Seeders\RolPermisoSeeder;
use Database\Seeders\RolSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ColeccionLibroControllerTest extends TestCase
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
        $this->get('/colecciones-libro')->assertRedirect('/login');
    }

    public function test_lector_no_puede_acceder_al_modulo(): void
    {
        $lector = $this->createUserWithRole('lector');

        $this->actingAs($lector)
            ->get('/colecciones-libro')
            ->assertForbidden();

        $this->actingAs($lector)
            ->post('/colecciones-libro', [
                'nombre' => 'Colección Inválida',
                'descripcion' => 'Sin permiso.',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('colecciones_libro', 0);
    }

    public function test_bibliotecario_puede_ver_el_listado_de_colecciones(): void
    {
        ColeccionLibro::factory()->count(3)->create();
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->get('/colecciones-libro')
            ->assertOk()
            ->assertSee('Gestión de Colecciones');
    }

    public function test_director_puede_crear_una_coleccion(): void
    {
        $superAdmin = $this->createUserWithRole('super_admin');

        $response = $this->actingAs($superAdmin)
            ->post('/colecciones-libro', [
                'nombre' => 'Literatura Venezolana',
                'descripcion' => 'Obras venezolanas.',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/colecciones-libro')
            ->assertSessionHas('success', 'Colección creada exitosamente.');

        $this->assertDatabaseHas('colecciones_libro', [
            'nombre' => 'Literatura Venezolana',
            'descripcion' => 'Obras venezolanas.',
        ]);
    }

    public function test_nombre_es_obligatorio_al_crear(): void
    {
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->post('/colecciones-libro', [])
            ->assertSessionHasErrors(['nombre']);

        $this->assertDatabaseCount('colecciones_libro', 0);
    }

    public function test_nombre_debe_ser_unico_ignorando_eliminados(): void
    {
        ColeccionLibro::factory()->create(['nombre' => 'Colección Activa']);
        ColeccionLibro::factory()->create(['nombre' => 'Colección Borrada'])->delete();

        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->post('/colecciones-libro', [
                'nombre' => 'Colección Activa',
            ])
            ->assertSessionHasErrors('nombre');

        $this->actingAs($admin)
            ->post('/colecciones-libro', [
                'nombre' => 'Colección Borrada',
            ])
            ->assertSessionHasNoErrors();
    }

    public function test_bibliotecario_puede_actualizar_una_coleccion(): void
    {
        $coleccion = ColeccionLibro::factory()->create();
        $admin = $this->createUserWithRole('admin');

        $response = $this->actingAs($admin)
            ->put("/colecciones-libro/{$coleccion->id}", [
                'nombre' => 'Colección Actualizada',
                'descripcion' => $coleccion->descripcion,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/colecciones-libro')
            ->assertSessionHas('success', 'Colección actualizada correctamente.');

        $this->assertSame('Colección Actualizada', $coleccion->refresh()->nombre);
    }

    public function test_actualizacion_valida_nombre_contra_otros_registros(): void
    {
        $other = ColeccionLibro::factory()->create(['nombre' => 'Colección Ajena']);
        $coleccion = ColeccionLibro::factory()->create(['nombre' => 'Colección Propia']);
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->put("/colecciones-libro/{$coleccion->id}", [
                'nombre' => 'Colección Propia',
            ])
            ->assertSessionHasNoErrors();

        $this->actingAs($admin)
            ->put("/colecciones-libro/{$coleccion->id}", [
                'nombre' => $other->nombre,
            ])
            ->assertSessionHasErrors('nombre');
    }

    public function test_bibliotecario_puede_eliminar_coleccion_logicamente(): void
    {
        $coleccion = ColeccionLibro::factory()->create();
        $superAdmin = $this->createUserWithRole('super_admin');

        $response = $this->actingAs($superAdmin)
            ->delete("/colecciones-libro/{$coleccion->id}");

        $response
            ->assertRedirect('/colecciones-libro')
            ->assertSessionHas('success', 'Colección eliminada correctamente.');

        $this->assertSoftDeleted($coleccion);
    }

    public function test_nombre_debe_ser_unico_al_crear(): void
    {
        ColeccionLibro::factory()->create(['nombre' => 'Colección Única']);
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->post('/colecciones-libro', [
                'nombre' => 'Colección Única',
            ])
            ->assertSessionHasErrors('nombre');
    }

    public function test_actualizacion_ignora_el_nombre_propio(): void
    {
        $coleccion = ColeccionLibro::factory()->create(['nombre' => 'Nombre Propio']);
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->put("/colecciones-libro/{$coleccion->id}", [
                'nombre' => 'Nombre Propio',
            ])
            ->assertSessionHasNoErrors();
    }

    public function test_bibliotecario_puede_ver_una_coleccion_con_sus_libros(): void
    {
        $coleccion = ColeccionLibro::factory()->create([
            'nombre' => 'Colección Visible',
            'descripcion' => 'Descripción de la colección.',
        ]);
        $libro = Libro::factory()->create(['titulo' => 'Libro Asociado']);
        $libro->colecciones()->attach($coleccion->id);
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->get("/colecciones-libro/{$coleccion->id}")
            ->assertOk()
            ->assertSee('Colección Visible')
            ->assertSee('Descripción de la colección.')
            ->assertSee('Libro Asociado');
    }

    public function test_detalle_devuelve_404_para_coleccion_eliminada(): void
    {
        $coleccion = ColeccionLibro::factory()->create();
        $coleccion->delete();
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->get("/colecciones-libro/{$coleccion->id}")
            ->assertNotFound();
    }

    public function test_listado_soporta_filtro_de_busqueda(): void
    {
        ColeccionLibro::factory()->create(['nombre' => 'Literatura Venezolana']);
        ColeccionLibro::factory()->create(['nombre' => 'Ciencia Ficción']);
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->get('/colecciones-libro?search=venezolana')
            ->assertOk()
            ->assertSee('Literatura Venezolana')
            ->assertDontSee('Ciencia Ficción');
    }

    public function test_listado_pagina_quince_registros_por_pagina(): void
    {
        ColeccionLibro::factory()->count(16)->create();
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->get('/colecciones-libro')
            ->assertOk()
            ->assertViewHas('colecciones', function ($paginator) {
                return $paginator->perPage() === 15 && $paginator->total() === 16;
            });
    }

    public function test_listado_valida_la_busqueda(): void
    {
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->get('/colecciones-libro?search='.str_repeat('a', 256))
            ->assertSessionHasErrors('search');
    }

    public function test_director_puede_crear_coleccion_con_datos_completos(): void
    {
        $superAdmin = $this->createUserWithRole('super_admin');

        $this->actingAs($superAdmin)
            ->post('/colecciones-libro', [
                'nombre' => 'Literatura Venezolana',
                'descripcion' => 'Obras venezolanas.',
                'tipo' => 'Serie',
                'editorial' => 'Monte Ávila',
                'anio' => 1985,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/colecciones-libro');

        $this->assertDatabaseHas('colecciones_libro', [
            'nombre' => 'Literatura Venezolana',
            'tipo' => 'Serie',
            'editorial' => 'Monte Ávila',
            'anio' => 1985,
        ]);
    }

    public function test_anio_debe_ser_un_entero_valido(): void
    {
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->post('/colecciones-libro', [
                'nombre' => 'Colección Año Inválido',
                'anio' => 'mil novecientos',
            ])
            ->assertSessionHasErrors('anio');

        $this->actingAs($admin)
            ->post('/colecciones-libro', [
                'nombre' => 'Colección Año Futuro',
                'anio' => 2101,
            ])
            ->assertSessionHasErrors('anio');
    }
}
