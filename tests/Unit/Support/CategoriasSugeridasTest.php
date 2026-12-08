<?php

declare(strict_types=1);

namespace Tests\Unit\Support;

use App\Support\CategoriasSugeridas;
use Tests\TestCase;

class CategoriasSugeridasTest extends TestCase
{
    public function test_el_catalogo_no_tiene_nombres_duplicados(): void
    {
        $nombres = array_map(
            static fn (array $sugerencia): string => CategoriasSugeridas::normalizar($sugerencia['nombre']),
            CategoriasSugeridas::todas()
        );

        $this->assertSame(count($nombres), count(array_unique($nombres)));
    }

    public function test_normaliza_mayusculas_acentos_y_espacios(): void
    {
        $this->assertSame('poesia', CategoriasSugeridas::normalizar('  Poesía  '));
        $this->assertSame('novela historica', CategoriasSugeridas::normalizar('Novela   Histórica'));
    }

    public function test_marca_como_registradas_las_existentes_incluyendo_borradas(): void
    {
        $sugerencias = collect(CategoriasSugeridas::paraFormulario([
            'Poesía',
            '  novela   histórica ',
        ]))->keyBy('nombre');

        $this->assertTrue($sugerencias['Poesía']['registrada']);
        $this->assertTrue($sugerencias['Novela histórica']['registrada']);
        $this->assertFalse($sugerencias['Cuento']['registrada']);
    }
}
