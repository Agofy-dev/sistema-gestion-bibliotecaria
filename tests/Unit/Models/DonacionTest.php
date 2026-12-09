<?php

declare(strict_types=1);

namespace Tests\Unit\Models;

use App\Models\Donacion;
use App\Models\Donante;
use App\Models\Ejemplar;
use App\Models\RenglonDonacion;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DonacionTest extends TestCase
{
    use RefreshDatabase;

    public function test_los_catalogos_del_dominio_se_exponen_con_etiquetas_en_espanol(): void
    {
        $this->assertSame(
            ['BIBLIOGRAFICA', 'ARTICULOS', 'MONETARIA'],
            array_keys(Donacion::tipos())
        );
        $this->assertSame(
            ['RECIBIDA', 'ACEPTADA', 'RECHAZADA'],
            array_keys(Donacion::estados())
        );
        $this->assertSame(
            ['BOLIVARES', 'DOLARES', 'EUROS'],
            array_keys(Donacion::monedas())
        );
        $this->assertSame('Bibliográfica', Donacion::tipos()[Donacion::TIPO_BIBLIOGRAFICA]);
    }

    public function test_convertir_importe_fechas_y_decisor_nulo(): void
    {
        $donacion = Donacion::factory()->monetaria()->create([
            'monto' => 150.5,
            'recibida_en' => '2026-11-30 09:30:00',
        ]);

        $this->assertSame('150.50', $donacion->monto);
        $this->assertInstanceOf(Carbon::class, $donacion->recibida_en);
        $this->assertSame('2026-11-30 09:30:00', $donacion->recibida_en->format('Y-m-d H:i:s'));
        $this->assertNull($donacion->decidida_en);
        $this->assertNull($donacion->decidido_por_id);
        $this->assertTrue($donacion->esMonetaria());
        $this->assertTrue($donacion->estaRecibida());
        $this->assertTrue($donacion->puedeSerDecidida());
    }

    public function test_el_estado_decidido_convierte_fechas_y_ayudas(): void
    {
        $donacion = Donacion::factory()->aceptada()->create([
            'decidida_en' => '2026-11-30 12:00:00',
        ]);

        $this->assertInstanceOf(Carbon::class, $donacion->decidida_en);
        $this->assertTrue($donacion->estaAceptada());
        $this->assertFalse($donacion->estaRechazada());
        $this->assertFalse($donacion->puedeSerDecidida());
        $this->assertNotNull($donacion->decidido_por_id);
    }

    public function test_las_relaciones_resuelven_donante_y_usuarios(): void
    {
        $donante = Donante::factory()->create();
        $registrado = Usuario::factory()->create();
        $decide = Usuario::factory()->create();

        $donacion = Donacion::factory()->create([
            'donante_id' => $donante->id,
            'registrado_por_id' => $registrado->id,
            'decidido_por_id' => $decide->id,
            'estado' => Donacion::ESTADO_ACEPTADA,
            'decidida_en' => now(),
        ]);

        $this->assertTrue($donacion->donante->is($donante));
        $this->assertTrue($donacion->registradoPor->is($registrado));
        $this->assertTrue($donacion->decididoPor->is($decide));
        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Relations\HasMany::class, $donacion->ejemplares());
    }

    public function test_los_scopes_filtran_por_estado_tipo_y_busqueda(): void
    {
        $bibliografica = Donacion::factory()->create([
            'tipo_donacion' => Donacion::TIPO_BIBLIOGRAFICA,
            'descripcion' => 'Lote de novelas',
        ]);
        $monetaria = Donacion::factory()->monetaria()->aceptada()->create([
            'descripcion' => 'Aporte para estanterías',
        ]);
        Donacion::factory()->rechazada()->create([
            'tipo_donacion' => Donacion::TIPO_ARTICULOS,
            'descripcion' => 'Material de oficina',
        ]);

        $this->assertTrue(Donacion::porEstado(Donacion::ESTADO_ACEPTADA)->get()->contains($monetaria));
        $this->assertFalse(Donacion::porEstado(Donacion::ESTADO_ACEPTADA)->get()->contains($bibliografica));

        $this->assertTrue(Donacion::porTipo(Donacion::TIPO_MONETARIA)->get()->contains($monetaria));
        $this->assertFalse(Donacion::porTipo(Donacion::TIPO_MONETARIA)->get()->contains($bibliografica));

        $this->assertTrue(Donacion::buscar('estanterías')->get()->contains($monetaria));
        $this->assertTrue(Donacion::buscar($monetaria->donante->nombre)->get()->contains($monetaria));
        $this->assertFalse(Donacion::buscar('estanterías')->get()->contains($bibliografica));
    }

    public function test_los_estados_de_la_fabrica_producen_registros_consistentes(): void
    {
        $recibida = Donacion::factory()->recibida()->create();
        $aceptada = Donacion::factory()->aceptada()->create();
        $rechazada = Donacion::factory()->rechazada()->create();
        $monetaria = Donacion::factory()->monetaria()->create();

        $this->assertSame(Donacion::ESTADO_RECIBIDA, $recibida->estado);
        $this->assertNull($recibida->decidida_en);
        $this->assertSame(Donacion::ESTADO_ACEPTADA, $aceptada->estado);
        $this->assertNotNull($aceptada->decidida_en);
        $this->assertSame(Donacion::ESTADO_RECHAZADA, $rechazada->estado);
        $this->assertNotNull($rechazada->observaciones_decision);
        $this->assertTrue($monetaria->esMonetaria());
        $this->assertNotNull($monetaria->monto);
        $this->assertNotNull($monetaria->moneda);
    }

    public function test_el_esquema_coincide_con_el_contrato_de_donacion(): void
    {
        $this->assertTrue(Schema::hasColumns('donaciones', [
            'id',
            'donante_id',
            'registrado_por_id',
            'tipo_donacion',
            'recibida_en',
            'descripcion',
            'observaciones',
            'monto',
            'moneda',
            'estado',
            'decidido_por_id',
            'decidida_en',
            'observaciones_decision',
            'created_at',
            'updated_at',
        ]));

        $this->assertTrue(Schema::hasColumn('ejemplares', 'donacion_id'));
    }

    public function test_el_ejemplar_pertenece_a_su_donacion(): void
    {
        $donacion = Donacion::factory()->aceptada()->create();
        $ejemplar = Ejemplar::factory()->desdeDonacion($donacion)->create();

        $this->assertTrue($ejemplar->donacion->is($donacion));
        $this->assertTrue($donacion->ejemplares->contains($ejemplar));
    }

    public function test_resume_los_tipos_de_renglones_y_sus_importes_por_moneda(): void
    {
        $donacion = Donacion::factory()->create();

        RenglonDonacion::factory()->bibliografico()->create(['donacion_id' => $donacion->id]);
        RenglonDonacion::factory()->bibliografico()->create(['donacion_id' => $donacion->id]);
        RenglonDonacion::factory()->articulo()->create(['donacion_id' => $donacion->id]);
        RenglonDonacion::factory()->monetario()->create([
            'donacion_id' => $donacion->id,
            'monto' => '100.25',
            'moneda' => Donacion::MONEDA_DOLARES,
        ]);
        RenglonDonacion::factory()->monetario()->create([
            'donacion_id' => $donacion->id,
            'monto' => '50.25',
            'moneda' => Donacion::MONEDA_DOLARES,
        ]);
        RenglonDonacion::factory()->monetario()->create([
            'donacion_id' => $donacion->id,
            'monto' => '10.00',
            'moneda' => Donacion::MONEDA_BOLIVARES,
        ]);

        $donacion->load('renglones');

        $resumen = $donacion->resumenTiposRenglones();

        $this->assertSame(2, $resumen[Donacion::TIPO_BIBLIOGRAFICA]['cantidad']);
        $this->assertSame(1, $resumen[Donacion::TIPO_ARTICULOS]['cantidad']);
        $this->assertSame(3, $resumen[Donacion::TIPO_MONETARIA]['cantidad']);

        $importes = $donacion->importesMonetarios();

        $this->assertEqualsWithDelta(150.50, $importes[Donacion::MONEDA_DOLARES], 0.001);
        $this->assertEqualsWithDelta(10.00, $importes[Donacion::MONEDA_BOLIVARES], 0.001);
    }

    public function test_una_donacion_sin_renglones_conserva_el_importe_del_encabezado(): void
    {
        $donacion = Donacion::factory()->monetaria()->create([
            'monto' => '99.90',
            'moneda' => Donacion::MONEDA_EUROS,
        ]);

        $donacion->load('renglones');

        $this->assertSame([], $donacion->resumenTiposRenglones());
        $this->assertEqualsWithDelta(99.90, $donacion->importesMonetarios()[Donacion::MONEDA_EUROS], 0.001);
    }
}
