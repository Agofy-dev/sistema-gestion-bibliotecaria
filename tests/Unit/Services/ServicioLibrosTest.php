<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Models\Autor;
use App\Models\CategoriaLibro;
use App\Models\ColeccionLibro;
use App\Models\Ejemplar;
use App\Models\Libro;
use App\Models\Lectura;
use App\Services\ServicioLibros;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class ServicioLibrosTest extends TestCase
{
    use RefreshDatabase;

    private function servicio(): ServicioLibros
    {
        return new ServicioLibros;
    }

    public function test_crear_libro_sincroniza_pivotes(): void
    {
        $autor = Autor::factory()->create();
        $categoria = CategoriaLibro::factory()->create();
        $coleccion = ColeccionLibro::factory()->create();

        $libro = $this->servicio()->crearLibro([
            'titulo' => 'Servicio Libro',
            'isbn' => '9783333333333',
            'observaciones' => 'Creado desde el servicio.',
            'autores' => [$autor->id],
            'categorias' => [$categoria->id],
            'colecciones' => [$coleccion->id],
        ]);

        $this->assertSame('Servicio Libro', $libro->titulo);
        $this->assertTrue($libro->autores()->whereKey($autor->id)->exists());
        $this->assertTrue($libro->categorias()->whereKey($categoria->id)->exists());
        $this->assertTrue($libro->colecciones()->whereKey($coleccion->id)->exists());
    }

    public function test_actualizar_libro_desvincula_pivotes_vacios(): void
    {
        $libro = Libro::factory()->create();
        $libro->autores()->attach(Autor::factory()->create()->id);

        $this->servicio()->actualizarLibro($libro, [
            'titulo' => 'Actualizado',
            'autores' => [],
            'categorias' => [],
            'colecciones' => [],
        ]);

        $this->assertCount(0, $libro->refresh()->autores);
    }

    public function test_consulta_ejemplares_busca_codigo_barras(): void
    {
        $libro = Libro::factory()->create();
        Ejemplar::factory()->create(['libro_id' => $libro->id, 'codigo_barras' => 'BC-UNIQUE-1']);
        Ejemplar::factory()->create(['libro_id' => $libro->id, 'codigo_barras' => 'BC-OTHER-2']);

        $this->assertEquals(1, $this->servicio()->consultaEjemplares('BC-UNIQUE-1')->count());
    }

    public function test_consulta_ejemplares_filtra_por_estado_operativo(): void
    {
        $libro = Libro::factory()->create();
        Ejemplar::factory()->create(['libro_id' => $libro->id, 'estado_operativo' => Ejemplar::ESTADO_ACTIVO]);
        Ejemplar::factory()->create(['libro_id' => $libro->id, 'estado_operativo' => Ejemplar::ESTADO_PERDIDO]);

        $this->assertEquals(
            1,
            $this->servicio()->consultaEjemplares('', Ejemplar::ESTADO_PERDIDO)->count()
        );
    }

    public function test_asegurar_ejemplar_disponible_pasa_si_esta_libre(): void
    {
        $ejemplar = Ejemplar::factory()->create();

        $this->servicio()->asegurarEjemplarDisponible($ejemplar);

        $this->assertTrue(true);
    }

    public function test_asegurar_ejemplar_con_lectura_activa_aborta_422(): void
    {
        $ejemplar = Ejemplar::factory()->create();
        Lectura::factory()->paraEjemplar($ejemplar)->create();

        $this->expectException(HttpException::class);
        $this->servicio()->asegurarEjemplarDisponible($ejemplar);
    }

    public function test_consulta_filtrada_combina_busqueda_y_coleccion(): void
    {
        $coleccion = ColeccionLibro::factory()->create();
        $matching = Libro::factory()->create(['titulo' => 'Filtro Colección']);
        $matching->colecciones()->attach($coleccion->id);
        Libro::factory()->create(['titulo' => 'Filtro Colección']);

        $this->assertEquals(
            1,
            $this->servicio()->consultaFiltrada('Filtro Colección', null, null, $coleccion->id)->count()
        );
    }
}
