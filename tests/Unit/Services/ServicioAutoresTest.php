<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Models\Autor;
use App\Services\ServicioAutores;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServicioAutoresTest extends TestCase
{
    use RefreshDatabase;

    private function servicio(): ServicioAutores
    {
        return new ServicioAutores;
    }

    public function test_crear_guarda_los_datos_del_autor(): void
    {
        $autor = $this->servicio()->crear([
            'nombre' => 'Gabriel',
            'apellido' => 'García Márquez',
            'fecha_nacimiento' => '1927-03-06',
            'nacionalidad' => 'Colombiana',
        ]);

        $this->assertSame('García Márquez', $autor->apellido);
        $this->assertSame('Colombiana', $autor->nacionalidad);
        $this->assertSame('1927-03-06', $autor->fecha_nacimiento?->format('Y-m-d'));
    }

    public function test_listar_filtra_por_apellido(): void
    {
        Autor::factory()->create(['nombre' => 'Gabriel', 'apellido' => 'García Márquez']);
        Autor::factory()->create(['nombre' => 'Teresa', 'apellido' => 'de la Parra']);

        $resultado = $this->servicio()->listar('garcía');

        $this->assertSame(1, $resultado->total());
    }

    public function test_eliminar_aplica_borrado_logico(): void
    {
        $autor = Autor::factory()->create();

        $this->servicio()->eliminar($autor);

        $this->assertSoftDeleted('autores', ['id' => $autor->id]);
    }
}
