<?php

declare(strict_types=1);

namespace Tests\Unit\Models;

use App\Models\Autor;
use App\Models\CategoriaLibro;
use App\Models\ColeccionLibro;
use App\Models\Libro;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class EsquemaCatalogoTest extends TestCase
{
    use RefreshDatabase;

    public function test_tablas_de_referencia_coinciden_con_columnas_objetivo(): void
    {
        $this->assertEqualsCanonicalizing(
            ['id', 'nombre', 'apellido', 'fecha_nacimiento', 'nacionalidad', 'created_at', 'updated_at', 'deleted_at'],
            DB::getSchemaBuilder()->getColumnListing('autores')
        );

        $this->assertEqualsCanonicalizing(
            ['id', 'nombre', 'descripcion', 'created_at', 'updated_at', 'deleted_at'],
            DB::getSchemaBuilder()->getColumnListing('categorias_libro')
        );

        $this->assertEqualsCanonicalizing(
            ['id', 'nombre', 'descripcion', 'tipo', 'editorial', 'anio', 'created_at', 'updated_at', 'deleted_at'],
            DB::getSchemaBuilder()->getColumnListing('colecciones_libro')
        );
    }

    public function test_pivotes_solo_tienen_las_dos_columnas_de_clave_compuesta(): void
    {
        $this->assertSame(['libro_id', 'autor_id'], DB::getSchemaBuilder()->getColumnListing('autor_libro'));
        $this->assertSame(
            ['libro_id', 'categoria_libro_id'],
            DB::getSchemaBuilder()->getColumnListing('libro_categoria')
        );
        $this->assertSame(
            ['libro_id', 'coleccion_libro_id'],
            DB::getSchemaBuilder()->getColumnListing('libro_coleccion')
        );
    }

    public function test_pivote_rechaza_pares_duplicados(): void
    {
        $libro = Libro::factory()->create();
        $autor = Autor::factory()->create();

        DB::table('autor_libro')->insert(['libro_id' => $libro->id, 'autor_id' => $autor->id]);

        $this->expectException(QueryException::class);

        DB::table('autor_libro')->insert(['libro_id' => $libro->id, 'autor_id' => $autor->id]);
    }

    public function test_relaciones_siguen_funcionando_tras_reconstruir_pivotes(): void
    {
        $libro = Libro::factory()->create();
        $autor = Autor::factory()->create();
        $categoria = CategoriaLibro::factory()->create();
        $coleccion = ColeccionLibro::factory()->create();

        $libro->autores()->attach($autor->id);
        $libro->categorias()->attach($categoria->id);

        $this->assertTrue($libro->autores()->whereKey($autor->id)->exists());
        $this->assertTrue($libro->categorias()->whereKey($categoria->id)->exists());
        $this->assertContains('descripcion', $coleccion->getFillable());
    }
}
