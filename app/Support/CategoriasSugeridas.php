<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Catálogo curado de categorías sugeridas para bibliotecas culturales,
 * literarias e históricas. No se persiste en base de datos.
 */
class CategoriasSugeridas
{
    /**
     * @return array<int, array{nombre: string, descripcion: string}>
     */
    public static function todas(): array
    {
        return [
            [
                'nombre' => 'Poesía',
                'descripcion' => 'Obras en verso y antologías poéticas.',
            ],
            [
                'nombre' => 'Novela',
                'descripcion' => 'Narrativa extensa de ficción.',
            ],
            [
                'nombre' => 'Cuento',
                'descripcion' => 'Relatos breves y colecciones de cuentos.',
            ],
            [
                'nombre' => 'Ensayo',
                'descripcion' => 'Reflexión crítica y pensamiento en prosa.',
            ],
            [
                'nombre' => 'Teatro',
                'descripcion' => 'Dramaturgia y textos escénicos.',
            ],
            [
                'nombre' => 'Crónica',
                'descripcion' => 'Testimonio y periodismo narrativo.',
            ],
            [
                'nombre' => 'Novela histórica',
                'descripcion' => 'Ficción ambientada en hechos históricos.',
            ],
            [
                'nombre' => 'Literatura infantil y juvenil',
                'descripcion' => 'Obras para primeras lecturas y jóvenes.',
            ],
            [
                'nombre' => 'Literatura venezolana',
                'descripcion' => 'Autores y obras de Venezuela.',
            ],
            [
                'nombre' => 'Literatura latinoamericana',
                'descripcion' => 'Voces y tradiciones de América Latina.',
            ],
            [
                'nombre' => 'Literatura universal',
                'descripcion' => 'Clásicos y obras representativas del mundo.',
            ],
            [
                'nombre' => 'Biografía y memorias',
                'descripcion' => 'Vidas, autobiografías y testimonios personales.',
            ],
            [
                'nombre' => 'Literatura de viajes',
                'descripcion' => 'Crónicas y relatos de travesías y territorios.',
            ],
        ];
    }

    public static function normalizar(string $nombre): string
    {
        $nombre = Str::ascii(mb_strtolower(trim($nombre), 'UTF-8'));

        return trim((string) preg_replace('/\s+/', ' ', $nombre));
    }

    /**
     * @param  iterable<int, string>  $existentes
     * @return array<int, array{nombre: string, descripcion: string, registrada: bool}>
     */
    public static function paraFormulario(iterable $existentes): array
    {
        $normalizados = [];

        foreach ($existentes as $nombre) {
            $normalizados[] = self::normalizar((string) $nombre);
        }

        return array_map(
            static fn (array $sugerencia): array => [
                'nombre' => $sugerencia['nombre'],
                'descripcion' => $sugerencia['descripcion'],
                'registrada' => in_array(self::normalizar($sugerencia['nombre']), $normalizados, true),
            ],
            self::todas()
        );
    }
}
