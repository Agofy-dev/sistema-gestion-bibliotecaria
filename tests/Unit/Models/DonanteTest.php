<?php

declare(strict_types=1);

namespace Tests\Unit\Models;

use App\Models\Donacion;
use App\Models\Donante;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DonanteTest extends TestCase
{
    use RefreshDatabase;

    public function test_expone_los_tipos_de_donante_en_espanol(): void
    {
        $this->assertSame(
            ['PERSONA_NATURAL', 'PERSONA_JURIDICA'],
            array_keys(Donante::tipos())
        );
        $this->assertSame('Persona jurídica', Donante::tipos()[Donante::TIPO_PERSONA_JURIDICA]);
    }

    public function test_tiene_muchas_donaciones(): void
    {
        $donante = Donante::factory()->create();

        Donacion::factory()->count(2)->create(['donante_id' => $donante->id]);

        $this->assertCount(2, $donante->donaciones);
        $this->assertInstanceOf(Donacion::class, $donante->donaciones->first());
    }

    public function test_los_scopes_filtran_por_tipo_y_busqueda(): void
    {
        $natural = Donante::factory()->natural()->create([
            'nombre' => 'Ana Pérez',
            'correo' => 'ana@example.test',
            'telefono' => '0414-111-2233',
        ]);

        $juridica = Donante::factory()->juridica()->create([
            'nombre' => 'Fundación Cultural',
            'correo' => null,
            'telefono' => '0414-123-4567',
        ]);

        $this->assertTrue(Donante::porTipo(Donante::TIPO_PERSONA_JURIDICA)->get()->contains($juridica));
        $this->assertFalse(Donante::porTipo(Donante::TIPO_PERSONA_JURIDICA)->get()->contains($natural));

        $this->assertTrue(Donante::buscar('ana@example')->get()->contains($natural));
        $this->assertTrue(Donante::buscar('0414-123')->get()->contains($juridica));
        $this->assertFalse(Donante::buscar('0414-123')->get()->contains($natural));
    }

    public function test_un_donante_eliminado_logicamente_sigue_visible_desde_sus_donaciones(): void
    {
        $donante = Donante::factory()->create();
        $donacion = Donacion::factory()->create(['donante_id' => $donante->id]);

        $donante->delete();

        $this->assertSoftDeleted($donante);
        $this->assertTrue($donacion->fresh()->donante->is($donante));
    }
}
