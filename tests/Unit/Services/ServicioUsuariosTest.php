<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Models\Permiso;
use App\Services\ServicioUsuarios;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServicioUsuariosTest extends TestCase
{
    use RefreshDatabase;

    private function servicio(): ServicioUsuarios
    {
        return new ServicioUsuarios;
    }

    public function test_el_rol_lector_se_crea_si_no_existe(): void
    {
        $rol = $this->servicio()->rolLector();

        $this->assertEquals('lector', $rol->nombre);
        $this->assertEquals($rol->id, $this->servicio()->rolLector()->id);
    }

    public function test_resuelve_el_rol_para_super_admin(): void
    {
        $this->assertEquals(9, $this->servicio()->resolverRolId(9, true));
    }

    public function test_resuelve_el_rol_lector_por_defecto(): void
    {
        $lector = $this->servicio()->rolLector()->id;

        $this->assertEquals($lector, $this->servicio()->resolverRolId(null, false));
        $this->assertEquals(5, $this->servicio()->resolverRolId(null, false, 5));
    }

    public function test_sincroniza_los_permisos_del_rol(): void
    {
        $rol = $this->servicio()->rolLector();
        $permiso = Permiso::factory()->create();

        $this->servicio()->sincronizarPermisosRol($rol, [$permiso->id]);

        $this->assertTrue($rol->permisos()->whereKey($permiso->id)->exists());
    }
}
