<?php

declare(strict_types=1);

namespace Tests\Unit\Models;

use App\Models\Autor;
use App\Models\CategoriaLibro;
use App\Models\ColeccionLibro;
use App\Models\Ejemplar;
use App\Models\Libro;
use App\Services\ServicioLibros;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LibroTest extends TestCase
{
    use RefreshDatabase;

    public function test_libro_se_crea_sin_isbn(): void
    {
        $libro = Libro::create([
            'titulo' => 'Obra sin ISBN',
            'observaciones' => 'Ficha incompleta.',
        ]);

        $this->assertNull($libro->isbn);
        $this->assertDatabaseHas('libros', [
            'id' => $libro->id,
            'titulo' => 'Obra sin ISBN',
            'isbn' => null,
        ]);
    }

    public function test_libro_persiste_los_campos_bibliograficos(): void
    {
        $libro = Libro::create([
            'titulo' => 'Rayuela',
            'edicion' => '2a edición',
            'ciudad_publicacion' => 'Cumaná',
            'editorial' => 'Editorial Institucional',
            'anio_publicacion' => '1963',
            'numero_paginas' => '736',
            'volumen' => 'Tomo I',
            'isbn' => '9780307474728',
            'observaciones' => 'Primera impresión.',
            'codigo_dewey_cutter' => '863.6 C828',
            'imagen_portada' => 'portadas/rayuela.webp',
        ]);

        $libro->refresh();

        $this->assertSame('Rayuela', $libro->titulo);
        $this->assertSame('2a edición', $libro->edicion);
        $this->assertSame('Cumaná', $libro->ciudad_publicacion);
        $this->assertSame('Editorial Institucional', $libro->editorial);
        $this->assertSame(1963, $libro->anio_publicacion);
        $this->assertSame(736, $libro->numero_paginas);
        $this->assertSame('Tomo I', $libro->volumen);
        $this->assertSame('9780307474728', $libro->isbn);
        $this->assertSame('Primera impresión.', $libro->observaciones);
        $this->assertSame('863.6 C828', $libro->codigo_dewey_cutter);
        $this->assertSame('portadas/rayuela.webp', $libro->imagen_portada);
    }

    public function test_tabla_libros_coincide_con_las_columnas_objetivo(): void
    {
        $columns = DB::getSchemaBuilder()->getColumnListing('libros');

        $this->assertEqualsCanonicalizing([
            'id',
            'titulo',
            'edicion',
            'ciudad_publicacion',
            'editorial',
            'anio_publicacion',
            'numero_paginas',
            'volumen',
            'isbn',
            'observaciones',
            'codigo_dewey_cutter',
            'imagen_portada',
            'created_at',
            'updated_at',
            'deleted_at',
        ], $columns);

        $this->assertNotContains('coleccion_libro_id', $columns);

        $this->assertNotContains('title', $columns);
        $this->assertNotContains('description', $columns);
        $this->assertNotContains('stock', $columns);
        $this->assertNotContains('estado', $columns);
    }

    public function test_pertenece_a_muchos_autores(): void
    {
        $libro = Libro::factory()->create();
        $autor = Autor::factory()->create();
        $libro->autores()->attach($autor->id);

        $this->assertTrue($libro->autores()->whereKey($autor->id)->exists());
    }

    public function test_pertenece_a_muchas_categorias(): void
    {
        $libro = Libro::factory()->create();
        $categoria = CategoriaLibro::factory()->create();
        $libro->categorias()->attach($categoria->id);

        $this->assertTrue($libro->categorias()->whereKey($categoria->id)->exists());
    }

    public function test_libro_pertenece_a_muchas_colecciones(): void
    {
        $libro = Libro::factory()->create();
        $first = ColeccionLibro::factory()->create();
        $second = ColeccionLibro::factory()->create();

        $libro->colecciones()->attach([$first->id, $second->id]);

        $this->assertEqualsCanonicalizing(
            [$first->id, $second->id],
            $libro->refresh()->colecciones->pluck('id')->all()
        );
    }

    public function test_coleccion_eliminada_sigue_visible_en_la_relacion(): void
    {
        $libro = Libro::factory()->create();
        $coleccion = ColeccionLibro::factory()->create();
        $libro->colecciones()->attach($coleccion->id);
        $coleccion->delete();

        $this->assertNotNull($libro->refresh()->colecciones->first());
        $this->assertEquals($coleccion->id, $libro->colecciones->first()->id);
    }

    public function test_tiene_muchos_ejemplares(): void
    {
        $libro = Libro::factory()->create();
        Ejemplar::factory()->create(['libro_id' => $libro->id]);

        $this->assertCount(1, $libro->fresh()->ejemplares);
    }

    public function test_elimina_libro_con_soft_delete(): void
    {
        $libro = Libro::factory()->create();
        $libro->delete();

        $this->assertSoftDeleted('libros', ['id' => $libro->id]);
        $this->assertNull(Libro::find($libro->id));
    }

    public function test_consulta_filtrada_busca_titulo_e_isbn(): void
    {
        $service = app(ServicioLibros::class);
        Libro::factory()->create(['titulo' => 'Rayuela Única', 'isbn' => '9781111111111']);
        Libro::factory()->create(['titulo' => 'Otro Título', 'isbn' => '9782222222222']);

        $this->assertEquals(1, $service->consultaFiltrada('rayuela')->count());
        $this->assertEquals(1, $service->consultaFiltrada('9782222222222')->count());
    }
}
