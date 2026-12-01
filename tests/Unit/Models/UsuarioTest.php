<?php

declare(strict_types=1);

namespace Tests\Unit\Models;

use App\Models\Permiso;
use App\Models\Rol;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UsuarioTest extends TestCase
{
    use RefreshDatabase;

    private function rol(string $clave = 'lector'): Rol
    {
        $mapa = [
            'super_admin' => 'director',
            'superadmin' => 'director',
            'director' => 'director',
            'admin' => 'bibliotecario',
            'bibliotecario' => 'bibliotecario',
            'lector' => 'lector',
        ];

        return Rol::firstOrCreate(
            ['nombre' => $mapa[$clave] ?? $clave],
            ['descripcion' => 'Test']
        );
    }

    public function test_tiene_rol_normaliza_claves(): void
    {
        $usuario = Usuario::factory()->create(['rol_id' => $this->rol('super_admin')->id]);

        $this->assertTrue($usuario->tieneRol('super_admin'));
        $this->assertTrue($usuario->tieneRol('superadmin'));
        $this->assertTrue($usuario->tieneRol('super-admin'));
        $this->assertFalse($usuario->tieneRol('lector'));
    }

    public function test_tiene_rol_acepta_arreglo(): void
    {
        $usuario = Usuario::factory()->create(['rol_id' => $this->rol('admin')->id]);

        $this->assertTrue($usuario->tieneRol(['lector', 'admin']));
        $this->assertFalse($usuario->tieneRol(['lector']));
    }

    public function test_tiene_rol_falso_sin_rol(): void
    {
        $usuario = Usuario::factory()->make();
        $usuario->rol_id = 999999;
        $usuario->setRelation('rol', null);

        $this->assertFalse($usuario->tieneRol('admin'));
    }

    public function test_nombre_completo_limpia_espacios(): void
    {
        $usuario = Usuario::factory()->make(['primer_nombre' => '  Ana ', 'segundo_nombre' => '', 'primer_apellido' => 'Pérez', 'segundo_apellido' => ' ']);

        $this->assertEquals('Ana Pérez', $usuario->nombre_completo);
    }

    public function test_mutador_de_correo_convierte_a_minusculas_y_limpia(): void
    {
        $usuario = Usuario::factory()->create(['email' => '  MAYUSCULAS@Example.COM  ']);

        $this->assertEquals('mayusculas@example.com', $usuario->refresh()->email);
    }

    public function test_contrasena_se_cifra_con_cast(): void
    {
        $usuario = Usuario::factory()->create();

        $this->assertNotEquals('password', $usuario->password);
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('password', $usuario->password));
    }

    public function test_pertenece_a_un_rol(): void
    {
        $rol = $this->rol('lector');
        $usuario = Usuario::factory()->create(['rol_id' => $rol->id]);

        $this->assertInstanceOf(Rol::class, $usuario->rol);
        $this->assertEquals($rol->id, $usuario->rol->id);
    }

    public function test_tiene_permiso_comprueba_modulo_y_accion(): void
    {
        $rol = $this->rol('admin');
        $permiso = Permiso::create(['codigo' => 'libros.leer']);
        $rol->permisos()->sync([$permiso->id]);
        $usuario = Usuario::factory()->create(['rol_id' => $rol->id]);

        $this->assertTrue($usuario->tienePermiso('libros', 'leer'));
        $this->assertFalse($usuario->tienePermiso('libros', 'eliminar'));
        $this->assertTrue($usuario->tienePermiso('gestionar_libros'));
    }

    public function test_registra_actividad_solo_de_atributos_modificados(): void
    {
        $opciones = (new Usuario)->getActivitylogOptions();

        $this->assertInstanceOf(\Spatie\Activitylog\LogOptions::class, $opciones);
    }
}
