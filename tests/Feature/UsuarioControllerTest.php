<?php

namespace Tests\Feature;

use App\Models\Permiso;
use App\Models\Rol;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UsuarioControllerTest extends TestCase
{
    use RefreshDatabase;

    protected Rol $rolDirector;

    protected Rol $rolBibliotecario;

    protected Rol $rolLector;

    protected function setUp(): void
    {
        parent::setUp();

        $this->rolDirector = Rol::create(['nombre' => 'director', 'descripcion' => 'Acceso total']);
        $this->rolBibliotecario = Rol::create(['nombre' => 'bibliotecario', 'descripcion' => 'Gestión']);
        $this->rolLector = Rol::create(['nombre' => 'lector', 'descripcion' => 'Consulta']);

        $this->sembrarPermisos();
    }

    private function sembrarPermisos(): void
    {
        $lector = [
            'consultar_catalogo', 'consultar_disponibilidad', 'consultar_informacion_institucional',
            'consultar_estado_propio', 'leer_en_sala',
        ];

        $bibliotecario = array_merge($lector, [
            'gestionar_lecturas', 'gestionar_devoluciones', 'gestionar_libros',
            'gestionar_ejemplares', 'gestionar_categorias', 'registrar_donaciones',
        ]);

        $director = array_merge($bibliotecario, [
            'decidir_donaciones', 'gestionar_usuarios', 'gestionar_roles_usuarios',
            'gestionar_permisos_roles', 'gestionar_reportes', 'consultar_historial',
            'gestionar_incidencias_sanciones', 'administrar_reglas_sancion',
        ]);

        foreach ($director as $codigo) {
            Permiso::firstOrCreate(['codigo' => $codigo], ['descripcion' => $codigo]);
        }

        $this->rolDirector->permisos()->sync(Permiso::whereIn('codigo', $director)->pluck('id'));
        $this->rolBibliotecario->permisos()->sync(Permiso::whereIn('codigo', $bibliotecario)->pluck('id'));
        $this->rolLector->permisos()->sync(Permiso::whereIn('codigo', $lector)->pluck('id'));
    }

    private function usuarioConRol(Rol $rol): Usuario
    {
        return Usuario::factory()->create(['rol_id' => $rol->id]);
    }

    public function test_listado_de_usuarios_exige_autenticacion(): void
    {
        $this->get('/usuarios')->assertRedirect('/login');
    }

    public function test_lector_no_puede_acceder_a_la_gestion_de_usuarios(): void
    {
        $this->actingAs($this->usuarioConRol($this->rolLector))
            ->get('/usuarios')
            ->assertForbidden();

        $this->actingAs($this->usuarioConRol($this->rolLector))
            ->get('/usuarios/crear')
            ->assertForbidden();
    }

    public function test_director_puede_ver_el_listado_de_usuarios(): void
    {
        $this->actingAs($this->usuarioConRol($this->rolDirector))
            ->get('/usuarios')
            ->assertOk();
    }

    public function test_director_puede_registrar_un_usuario(): void
    {
        $this->actingAs($this->usuarioConRol($this->rolDirector))
            ->post('/usuarios', [
                'primer_nombre' => 'Nuevo',
                'segundo_nombre' => 'Usuario',
                'primer_apellido' => 'Ejemplo',
                'segundo_apellido' => 'Prueba',
                'cedula' => '99999999',
                'telefono' => '0414-5555555',
                'email' => 'nuevo@example.com',
                'password' => 'secret123',
                'password_confirmation' => 'secret123',
                'rol_id' => $this->rolLector->id,
            ])
            ->assertRedirect('/usuarios')
            ->assertSessionHas('success');

        $this->assertDatabaseHas('usuarios', [
            'email' => 'nuevo@example.com',
            'cedula' => '99999999',
            'telefono' => '0414-5555555',
            'rol_id' => $this->rolLector->id,
        ]);
    }

    public function test_bibliotecario_no_puede_crear_usuarios(): void
    {
        $this->actingAs($this->usuarioConRol($this->rolBibliotecario))
            ->post('/usuarios', [
                'primer_nombre' => 'Nuevo',
                'primer_apellido' => 'Ejemplo',
                'cedula' => '88888888',
                'email' => 'nuevo2@example.com',
                'password' => 'secret123',
                'password_confirmation' => 'secret123',
                'rol_id' => $this->rolLector->id,
            ])
            ->assertForbidden();
    }

    public function test_la_cedula_de_usuario_debe_ser_unica_al_registrar(): void
    {
        $this->usuarioConRol($this->rolDirector);

        $this->actingAs($this->usuarioConRol($this->rolDirector))
            ->post('/usuarios', [
                'primer_nombre' => 'Nuevo',
                'primer_apellido' => 'Ejemplo',
                'cedula' => $this->rolDirector->usuarios()->first()->cedula,
                'email' => 'nuevo3@example.com',
                'password' => 'secret123',
                'password_confirmation' => 'secret123',
                'rol_id' => $this->rolLector->id,
            ])
            ->assertSessionHasErrors('cedula');
    }

    public function test_director_puede_actualizar_un_usuario_conservando_campos_unicos(): void
    {
        $objetivo = $this->usuarioConRol($this->rolLector);

        $this->actingAs($this->usuarioConRol($this->rolDirector))
            ->put("/usuarios/{$objetivo->id}", [
                'primer_nombre' => 'Modificado',
                'primer_apellido' => $objetivo->primer_apellido,
                'cedula' => $objetivo->cedula,
                'telefono' => '0424-7777777',
                'email' => $objetivo->email,
                'rol_id' => $this->rolBibliotecario->id,
            ])
            ->assertRedirect('/usuarios')
            ->assertSessionHas('success');

        $this->assertDatabaseHas('usuarios', ['id' => $objetivo->id, 'primer_nombre' => 'Modificado', 'telefono' => '0424-7777777', 'rol_id' => $this->rolBibliotecario->id]);
    }

    public function test_director_puede_eliminar_logicamente_un_usuario(): void
    {
        $objetivo = $this->usuarioConRol($this->rolLector);

        $this->actingAs($this->usuarioConRol($this->rolDirector))
            ->delete("/usuarios/{$objetivo->id}")
            ->assertRedirect('/usuarios')
            ->assertSessionHas('success');

        $this->assertSoftDeleted('usuarios', ['id' => $objetivo->id]);
    }

    public function test_bibliotecario_no_puede_actualizar_usuarios(): void
    {
        $objetivo = $this->usuarioConRol($this->rolLector);

        $this->actingAs($this->usuarioConRol($this->rolBibliotecario))
            ->put("/usuarios/{$objetivo->id}", [
                'primer_nombre' => 'Intento',
                'primer_apellido' => $objetivo->primer_apellido,
                'cedula' => $objetivo->cedula,
                'email' => $objetivo->email,
                'rol_id' => $this->rolDirector->id,
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('usuarios', ['id' => $objetivo->id, 'rol_id' => $this->rolLector->id]);
    }

    public function test_el_listado_pagina_quince_registros_por_pagina(): void
    {
        Usuario::factory()->count(16)->create(['rol_id' => $this->rolLector->id]);

        $this->actingAs($this->usuarioConRol($this->rolDirector))
            ->get('/usuarios')
            ->assertOk()
            ->assertViewHas('usuarios', function ($paginador) {
                return $paginador->perPage() === 15;
            });
    }

    public function test_el_registro_cifra_la_contrasena(): void
    {
        $this->actingAs($this->usuarioConRol($this->rolDirector))
            ->post('/usuarios', [
                'primer_nombre' => 'Hash',
                'primer_apellido' => 'Prueba',
                'cedula' => 'V-77777777',
                'email' => 'hash@example.com',
                'password' => 'secret123',
                'password_confirmation' => 'secret123',
                'rol_id' => $this->rolLector->id,
            ])
            ->assertRedirect('/usuarios');

        $usuario = Usuario::where('email', 'hash@example.com')->first();
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('secret123', $usuario->password));
    }

    public function test_actualizar_sin_contrasena_conserva_la_actual(): void
    {
        $objetivo = $this->usuarioConRol($this->rolLector);
        $hashOriginal = $objetivo->password;

        $this->actingAs($this->usuarioConRol($this->rolDirector))
            ->put("/usuarios/{$objetivo->id}", [
                'primer_nombre' => 'SinClave',
                'primer_apellido' => $objetivo->primer_apellido,
                'cedula' => $objetivo->cedula,
                'email' => $objetivo->email,
                'rol_id' => $this->rolLector->id,
            ])
            ->assertRedirect('/usuarios');

        $this->assertEquals($hashOriginal, $objetivo->refresh()->password);
    }

    public function test_usuario_eliminado_no_aparece_en_el_listado(): void
    {
        $objetivo = $this->usuarioConRol($this->rolLector);
        $objetivo->delete();

        $this->actingAs($this->usuarioConRol($this->rolDirector))
            ->get('/usuarios')
            ->assertOk()
            ->assertDontSee($objetivo->email);
    }

    public function test_director_puede_ver_el_formulario_de_edicion(): void
    {
        $objetivo = $this->usuarioConRol($this->rolLector);

        $this->actingAs($this->usuarioConRol($this->rolDirector))
            ->get("/usuarios/{$objetivo->id}/editar")
            ->assertOk();
    }
}
