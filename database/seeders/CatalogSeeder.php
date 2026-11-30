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
        $garciaMarquez = Author::firstOrCreate(['name' => 'Gabriel García Márquez']);
        $deLaParra = Author::firstOrCreate(['name' => 'Teresa de la Parra']);
        $ramosSucre = Author::firstOrCreate(['name' => 'José Antonio Ramos Sucre']);

        $novela = BookCategory::firstOrCreate(
            ['name' => 'Novela'],
            ['description' => 'Narrativa extensa de ficción.']
        );
        $poesia = BookCategory::firstOrCreate(
            ['name' => 'Poesía'],
            ['description' => 'Obra en verso.']
        );

        $fondo = BookCollection::firstOrCreate(
            ['name' => 'Fondo Ramos Sucre'],
            ['description' => 'Obras del autor y su biblioteca personal.']
        );

        $cienAnios = Book::firstOrCreate(
            ['isbn' => '9780307474728'],
            [
                'title' => 'Cien años de soledad',
                'edition' => '1a edición',
                'publication_city' => 'Buenos Aires',
                'publisher' => 'Sudamericana',
                'publication_year' => 1967,
                'page_count' => 471,
                'observations' => 'Obra de referencia del realismo mágico.',
                'dewey_cutter' => '863.6 G216',
            ]
        );

        $ifigenia = Book::firstOrCreate(
            ['title' => 'Ifigenia'],
            [
                'publication_city' => 'Caracas',
                'publisher' => 'Editorial Nacional',
                'publication_year' => 1924,
                'page_count' => 320,
                'observations' => 'Novela epistolar venezolana.',
                'dewey_cutter' => '863.6 P259',
            ]
        );

        $torre = Book::firstOrCreate(
            ['title' => 'La torre de Timón'],
            [
                'publication_city' => 'Caracas',
                'publication_year' => 1925,
                'page_count' => 180,
                'observations' => 'Poesía de José Antonio Ramos Sucre.',
                'dewey_cutter' => '861.6 R175',
            ]
        );

        $cienAnios->authors()->syncWithoutDetaching([$garciaMarquez->id]);
        $cienAnios->categories()->syncWithoutDetaching([$novela->id]);

        $ifigenia->authors()->syncWithoutDetaching([$deLaParra->id]);
        $ifigenia->categories()->syncWithoutDetaching([$novela->id]);

        $torre->authors()->syncWithoutDetaching([$ramosSucre->id]);
        $torre->categories()->syncWithoutDetaching([$poesia->id]);
        $torre->collections()->syncWithoutDetaching([$fondo->id]);

        BookCopy::firstOrCreate(['barcode' => 'CAT-0001'], ['book_id' => $cienAnios->id]);
        BookCopy::firstOrCreate(['barcode' => 'CAT-0002'], ['book_id' => $ifigenia->id]);
        BookCopy::firstOrCreate(
            ['barcode' => 'CAT-0003'],
            ['book_id' => $torre->id, 'is_restricted' => true]
        );
    }
}
