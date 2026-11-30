<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Author;
use App\Models\Book;
use App\Models\BookCategory;
use App\Models\BookCollection;
use App\Models\BookCopy;
use Illuminate\Database\Seeder;

/**
 * Catálogo de demostración para desarrollo local y pruebas manuales.
 *
 * No se ejecuta en producción: `DatabaseSeeder` lo invoca solo en `local` o
 * `testing`. Las obras y autores son datos públicos reales.
 */
class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $garciaMarquez = Author::firstOrCreate(['nombre' => 'Gabriel García Márquez']);
        $deLaParra = Author::firstOrCreate(['nombre' => 'Teresa de la Parra']);
        $ramosSucre = Author::firstOrCreate(['nombre' => 'José Antonio Ramos Sucre']);

        $novela = BookCategory::firstOrCreate(
            ['nombre' => 'Novela'],
            ['descripcion' => 'Narrativa extensa de ficción.']
        );
        $poesia = BookCategory::firstOrCreate(
            ['nombre' => 'Poesía'],
            ['descripcion' => 'Obra en verso.']
        );

        $fondo = BookCollection::firstOrCreate(
            ['nombre' => 'Fondo Ramos Sucre'],
            ['descripcion' => 'Obras del autor y su biblioteca personal.']
        );

        $cienAnios = Book::firstOrCreate(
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

        $ifigenia = Book::firstOrCreate(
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

        $torre = Book::firstOrCreate(
            ['titulo' => 'La torre de Timón'],
            [
                'ciudad_publicacion' => 'Caracas',
                'anio_publicacion' => 1925,
                'numero_paginas' => 180,
                'observaciones' => 'Poesía de José Antonio Ramos Sucre.',
                'codigo_dewey_cutter' => '861.6 R175',
            ]
        );

        $cienAnios->authors()->syncWithoutDetaching([$garciaMarquez->id]);
        $cienAnios->categories()->syncWithoutDetaching([$novela->id]);

        $ifigenia->authors()->syncWithoutDetaching([$deLaParra->id]);
        $ifigenia->categories()->syncWithoutDetaching([$novela->id]);

        $torre->authors()->syncWithoutDetaching([$ramosSucre->id]);
        $torre->categories()->syncWithoutDetaching([$poesia->id]);
        $torre->collections()->syncWithoutDetaching([$fondo->id]);

        BookCopy::firstOrCreate(['codigo_barras' => 'CAT-0001'], ['libro_id' => $cienAnios->id]);
        BookCopy::firstOrCreate(['codigo_barras' => 'CAT-0002'], ['libro_id' => $ifigenia->id]);
        BookCopy::firstOrCreate(
            ['codigo_barras' => 'CAT-0003'],
            ['libro_id' => $torre->id, 'es_restringido' => true]
        );
    }
}
