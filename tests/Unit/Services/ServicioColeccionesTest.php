<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Models\ColeccionLibro;
use App\Models\Libro;
use App\Services\ServicioColecciones;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServicioColeccionesTest extends TestCase
{
    use RefreshDatabase;

    private function servicio(): ServicioColecciones
    {
        return new ServicioColecciones;
    }

    public function test_crear_guarda_los_datos_de_la_coleccion(): void
    {
        $coleccion = $this->servicio()->crear([
            'nombre' => 'Literatura Venezolana',
            'tipo' => 'Serie',
            'editorial' => 'Monte Ávila',
            'anio' => 1985,
        ]);

        $this->assertSame('Serie', $coleccion->tipo);
        $this->assertSame('Monte Ávila', $coleccion->editorial);
        $this->assertSame(1985, $coleccion->anio);
    }

    public function test_listar_incluye_el_conteo_de_libros(): void
    {
        $coleccion = ColeccionLibro::factory()->create();
        $libro = Libro::factory()->create();
        $libro->colecciones()->attach($coleccion->id);

        $resultado = $this->servicio()->listar();

        $this->assertSame(1, $resultado->first()?->libros_count);
    }

    public function test_eliminar_aplica_borrado_logico(): void
    {
        $coleccion = ColeccionLibro::factory()->create();

        $this->servicio()->eliminar($coleccion);

        $this->assertSoftDeleted('colecciones_libro', ['id' => $coleccion->id]);
    }
}
