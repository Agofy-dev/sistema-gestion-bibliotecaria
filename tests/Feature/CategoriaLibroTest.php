<?php

namespace Tests\Feature;

use App\Models\CategoriaLibro;
use App\Models\Rol;
use App\Models\Usuario;
use Database\Seeders\PermisoSeeder;
use Database\Seeders\RolPermisoSeeder;
use Database\Seeders\RolSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoriaLibroTest extends TestCase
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
        $this->get('/categorias-libro')->assertRedirect('/login');
    }

    public function test_lector_no_puede_acceder_al_modulo(): void
    {
        $lector = $this->createUserWithRole('lector');

        $this->actingAs($lector)
            ->get('/categorias-libro')
            ->assertForbidden();

        $this->actingAs($lector)
            ->post('/categorias-libro', [
                'nombre' => 'Categoría Inválida',
                'descripcion' => 'Sin permiso.',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('categorias_libro', 0);
    }

    public function test_bibliotecario_puede_ver_el_listado_de_categorias(): void
    {
        CategoriaLibro::factory()->count(3)->create();
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->get('/categorias-libro')
            ->assertOk()
            ->assertSee('Gestión de Categorías');
    }

    public function test_director_puede_crear_una_categoria(): void
    {
        $superAdmin = $this->createUserWithRole('super_admin');

        $response = $this->actingAs($superAdmin)
            ->post('/categorias-libro', [
                'nombre' => 'Novela Histórica',
                'descripcion' => 'Narrativa histórica.',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/categorias-libro')
            ->assertSessionHas('success', 'Categoría creada exitosamente.');

        $this->assertDatabaseHas('categorias_libro', [
            'nombre' => 'Novela Histórica',
            'descripcion' => 'Narrativa histórica.',
        ]);
    }

    public function test_nombre_es_obligatorio_al_crear(): void
    {
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->post('/categorias-libro', [])
            ->assertSessionHasErrors(['nombre']);

        $this->assertDatabaseCount('categorias_libro', 0);
    }

    public function test_nombre_debe_ser_unico_ignorando_eliminados(): void
    {
        CategoriaLibro::factory()->create(['nombre' => 'Categoría Activa']);
        CategoriaLibro::factory()->create(['nombre' => 'Categoría Borrada'])->delete();

        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->post('/categorias-libro', [
                'nombre' => 'Categoría Activa',
            ])
            ->assertSessionHasErrors('nombre');

        $this->actingAs($admin)
            ->post('/categorias-libro', [
                'nombre' => 'Categoría Borrada',
            ])
            ->assertSessionHasNoErrors();
    }

    public function test_bibliotecario_puede_actualizar_una_categoria(): void
    {
        $categoria = CategoriaLibro::factory()->create();
        $admin = $this->createUserWithRole('admin');

        $response = $this->actingAs($admin)
            ->put("/categorias-libro/{$categoria->id}", [
                'nombre' => 'Categoría Actualizada',
                'descripcion' => $categoria->descripcion,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/categorias-libro')
            ->assertSessionHas('success', 'Categoría actualizada correctamente.');

        $this->assertSame('Categoría Actualizada', $categoria->refresh()->nombre);
    }

    public function test_actualizacion_valida_nombre_contra_otros_registros(): void
    {
        $other = CategoriaLibro::factory()->create(['nombre' => 'Categoría Ajena']);
        $categoria = CategoriaLibro::factory()->create(['nombre' => 'Categoría Propia']);
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->put("/categorias-libro/{$categoria->id}", [
                'nombre' => 'Categoría Propia',
            ])
            ->assertSessionHasNoErrors();

        $this->actingAs($admin)
            ->put("/categorias-libro/{$categoria->id}", [
                'nombre' => $other->nombre,
            ])
            ->assertSessionHasErrors('nombre');
    }

    public function test_bibliotecario_puede_eliminar_categoria_logicamente(): void
    {
        $categoria = CategoriaLibro::factory()->create();
        $superAdmin = $this->createUserWithRole('super_admin');

        $response = $this->actingAs($superAdmin)
            ->delete("/categorias-libro/{$categoria->id}");

        $response
            ->assertRedirect('/categorias-libro')
            ->assertSessionHas('success', 'Categoría eliminada correctamente.');

        $this->assertSoftDeleted($categoria);
    }

    public function test_nombre_debe_ser_unico_al_crear(): void
    {
        CategoriaLibro::factory()->create(['nombre' => 'Novela Única']);
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->post('/categorias-libro', [
                'nombre' => 'Novela Única',
            ])
            ->assertSessionHasErrors('nombre');
    }

    public function test_actualizacion_ignora_el_nombre_propio(): void
    {
        $categoria = CategoriaLibro::factory()->create(['nombre' => 'Nombre Propio']);
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->put("/categorias-libro/{$categoria->id}", [
                'nombre' => 'Nombre Propio',
            ])
            ->assertSessionHasNoErrors();
    }

    public function test_bibliotecario_puede_ver_una_categoria(): void
    {
        $categoria = CategoriaLibro::factory()->create([
            'nombre' => 'Categoría Visible',
            'descripcion' => 'Descripción visible de la categoría.',
        ]);
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->get("/categorias-libro/{$categoria->id}")
            ->assertOk()
            ->assertSee('Categoría Visible')
            ->assertSee('Descripción visible de la categoría.');
    }

    public function test_detalle_devuelve_404_para_categoria_eliminada(): void
    {
        $categoria = CategoriaLibro::factory()->create();
        $categoria->delete();
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->get("/categorias-libro/{$categoria->id}")
            ->assertNotFound();
    }

    public function test_listado_soporta_filtro_de_busqueda(): void
    {
        CategoriaLibro::factory()->create(['nombre' => 'Novela Histórica']);
        CategoriaLibro::factory()->create(['nombre' => 'Poesía Moderna']);
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->get('/categorias-libro?search=novela')
            ->assertOk()
            ->assertSee('Novela Histórica')
            ->assertDontSee('Poesía Moderna');
    }

    public function test_listado_pagina_quince_registros_por_pagina(): void
    {
        CategoriaLibro::factory()->count(16)->create();
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->get('/categorias-libro')
            ->assertOk()
            ->assertViewHas('categorias', function ($paginator) {
                return $paginator->perPage() === 15 && $paginator->total() === 16;
            });
    }

    public function test_listado_valida_la_busqueda(): void
    {
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->get('/categorias-libro?search='.str_repeat('a', 256))
            ->assertSessionHasErrors('search');
    }

    public function test_formulario_de_creacion_muestra_explorar_y_sugerencias(): void
    {
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->get('/categorias-libro/crear')
            ->assertOk()
            ->assertSee('Explorar categorías')
            ->assertSee('Poesía')
            ->assertSee('Novela histórica')
            ->assertSee('Literatura venezolana');
    }

    public function test_sugerencias_marcan_las_categorias_existentes(): void
    {
        CategoriaLibro::factory()->create(['nombre' => 'Poesía']);
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->get('/categorias-libro/crear')
            ->assertOk()
            ->assertSee('Ya registrada');
    }

    public function test_sugerencias_marcan_las_categorias_eliminadas(): void
    {
        CategoriaLibro::factory()->create(['nombre' => 'Poesía'])->delete();
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->get('/categorias-libro/crear')
            ->assertOk()
            ->assertSee('Ya registrada');
    }
}
