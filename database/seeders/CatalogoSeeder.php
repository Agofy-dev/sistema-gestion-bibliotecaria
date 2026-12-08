<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Autor;
use App\Models\CategoriaLibro;
use App\Models\ColeccionLibro;
use App\Models\Ejemplar;
use App\Models\Libro;
use Illuminate\Database\Seeder;

/**
 * Catálogo de demostración para desarrollo local y pruebas manuales.
 *
 * No se ejecuta en producción: `DatabaseSeeder` lo invoca solo en `local` o
 * `testing`. Las obras y autores son datos públicos reales.
 */
class CatalogoSeeder extends Seeder
{
    public function run(): void
    {
        $garciaMarquez = Autor::firstOrCreate(
            ['nombre' => 'Gabriel'],
            [
                'apellido' => 'García Márquez',
                'fecha_nacimiento' => '1927-03-06',
                'nacionalidad' => 'Colombiana',
            ]
        );
        $deLaParra = Autor::firstOrCreate(
            ['nombre' => 'Teresa'],
            [
                'apellido' => 'de la Parra',
                'fecha_nacimiento' => '1889-10-05',
                'nacionalidad' => 'Venezolana',
            ]
        );
        $ramosSucre = Autor::firstOrCreate(
            ['nombre' => 'José Antonio'],
            [
                'apellido' => 'Ramos Sucre',
                'fecha_nacimiento' => '1889-04-09',
                'nacionalidad' => 'Venezolana',
            ]
        );

        $novela = CategoriaLibro::firstOrCreate(
            ['nombre' => 'Novela'],
            ['descripcion' => 'Narrativa extensa de ficción.']
        );
        $poesia = CategoriaLibro::firstOrCreate(
            ['nombre' => 'Poesía'],
            ['descripcion' => 'Obra en verso.']
        );

        $fondo = ColeccionLibro::firstOrCreate(
            ['nombre' => 'Fondo Ramos Sucre'],
            [
                'descripcion' => 'Obras del autor y su biblioteca personal.',
                'tipo' => 'Fondo',
                'editorial' => 'Casa Ramos Sucre',
                'anio' => 1889,
            ]
        );

        $cienAnios = Libro::firstOrCreate(
            ['isbn' => '9780307474728'],
            [
                'titulo' => 'Cien años de soledad',
                'edicion' => '1a edición',
                'ciudad_publicacion' => 'Buenos Aires',
                'editorial' => 'Sudamericana',
                'anio_publicacion' => 1967,
                'numero_paginas' => 471,
                'observaciones' => 'Obra de referencia del realismo mágico.',
                'codigo_dewey_cutter' => '863.6 G216',
            ]
        );

        $ifigenia = Libro::firstOrCreate(
            ['titulo' => 'Ifigenia'],
            [
                'ciudad_publicacion' => 'Caracas',
                'editorial' => 'Editorial Nacional',
                'anio_publicacion' => 1924,
                'numero_paginas' => 320,
                'observaciones' => 'Novela epistolar venezolana.',
                'codigo_dewey_cutter' => '863.6 P259',
            ]
        );

        $torre = Libro::firstOrCreate(
            ['titulo' => 'La torre de Timón'],
            [
                'ciudad_publicacion' => 'Caracas',
                'anio_publicacion' => 1925,
                'numero_paginas' => 180,
                'observaciones' => 'Poesía de José Antonio Ramos Sucre.',
                'codigo_dewey_cutter' => '861.6 R175',
            ]
        );

        $cienAnios->autores()->syncWithoutDetaching([$garciaMarquez->id]);
        $cienAnios->categorias()->syncWithoutDetaching([$novela->id]);

        $ifigenia->autores()->syncWithoutDetaching([$deLaParra->id]);
        $ifigenia->categorias()->syncWithoutDetaching([$novela->id]);

        $torre->autores()->syncWithoutDetaching([$ramosSucre->id]);
        $torre->categorias()->syncWithoutDetaching([$poesia->id]);
        $torre->colecciones()->syncWithoutDetaching([$fondo->id]);

        Ejemplar::firstOrCreate(['codigo_barras' => 'CAT-0001'], ['libro_id' => $cienAnios->id]);
        Ejemplar::firstOrCreate(['codigo_barras' => 'CAT-0002'], ['libro_id' => $ifigenia->id]);
        Ejemplar::firstOrCreate(
            ['codigo_barras' => 'CAT-0003'],
            ['libro_id' => $torre->id, 'es_restringido' => true]
        );
    }
}
