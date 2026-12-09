<?php

declare(strict_types=1);

namespace Tests\Unit\Models;

use App\Models\Rol;
use App\Models\Usuario;
use Database\Seeders\PermisoSeeder;
use Database\Seeders\RolPermisoSeeder;
use Database\Seeders\RolSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Matriz RBAC por defecto: el Bibliotecario gestiona incidencias y sanciones
 * pero solo el Director administra las reglas de sanción.
 */
class MatrizPermisosRbacTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolSeeder::class);
        $this->seed(PermisoSeeder::class);
        $this->seed(RolPermisoSeeder::class);
    }

    public function test_el_bibliotecario_gestiona_incidencias_sin_administrar_reglas(): void
    {
        $rol = Rol::porClave('bibliotecario');
        $this->assertNotNull($rol);

        $codigos = $rol->permisos()->pluck('codigo')->all();

        $this->assertContains('gestionar_incidencias_sanciones', $codigos);
        $this->assertNotContains('administrar_reglas_sancion', $codigos);

        $bibliotecario = Usuario::factory()->create(['rol_id' => $rol->id]);

        $this->assertTrue($bibliotecario->tienePermiso('gestionar_incidencias_sanciones'));
        $this->assertFalse($bibliotecario->tienePermiso('administrar_reglas_sancion'));
    }

    public function test_solo_el_director_administra_las_reglas_de_sancion(): void
    {
        $director = Rol::porClave('director');
        $lector = Rol::porClave('lector');
        $this->assertNotNull($director);
        $this->assertNotNull($lector);

        $this->assertContains(
            'administrar_reglas_sancion',
            $director->permisos()->pluck('codigo')->all()
        );
        $this->assertNotContains(
            'administrar_reglas_sancion',
            $lector->permisos()->pluck('codigo')->all()
        );
    }
}
