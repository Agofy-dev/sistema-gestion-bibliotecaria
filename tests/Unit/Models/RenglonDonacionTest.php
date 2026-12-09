<?php

declare(strict_types=1);

namespace Tests\Unit\Models;

use App\Models\Donacion;
use App\Models\Donante;
use App\Models\RenglonDonacion;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class RenglonDonacionTest extends TestCase
{
    use RefreshDatabase;

    public function test_el_esquema_coincide_con_el_contrato_del_renglon(): void
    {
        $this->assertTrue(Schema::hasTable('renglones_donacion'));

        $this->assertTrue(Schema::hasColumns('renglones_donacion', [
            'id',
            'donacion_id',
            'tipo',
            'descripcion',
            'autor',
            'cantidad',
            'monto',
            'moneda',
            'created_at',
            'updated_at',
        ]));
    }

    public function test_los_indices_de_donacion_y_tipo_existen(): void
    {
        $nombres = collect(Schema::getIndexes('renglones_donacion'))->pluck('name')->all();

        $this->assertContains('renglones_donacion_donacion_id_index', $nombres);
        $this->assertContains('renglones_donacion_tipo_index', $nombres);
    }

    public function test_el_modelo_convierte_cantidad_e_importe(): void
    {
        $renglon = RenglonDonacion::factory()->monetario()->create([
            'monto' => 1250.5,
        ]);

        $this->assertNull($renglon->cantidad);
        $this->assertSame('1250.50', $renglon->monto);

        $bibliografico = RenglonDonacion::factory()->create(['cantidad' => '3']);

        $this->assertSame(3, $bibliografico->cantidad);
    }

    public function test_los_catalogos_y_etiquetas_estan_en_espanol(): void
    {
        $this->assertSame(
            ['BIBLIOGRAFICA', 'ARTICULOS', 'MONETARIA'],
            array_keys(RenglonDonacion::tipos())
        );
        $this->assertSame(
            ['BOLIVARES', 'DOLARES', 'EUROS'],
            array_keys(RenglonDonacion::monedas())
        );

        $bibliografico = RenglonDonacion::factory()->create();
        $articulo = RenglonDonacion::factory()->articulo()->create();
        $monetario = RenglonDonacion::factory()->monetario()->create([
            'moneda' => Donacion::MONEDA_EUROS,
        ]);

        $this->assertSame('Bibliográfica', $bibliografico->etiquetaTipo());
        $this->assertSame('Artículos', $articulo->etiquetaTipo());
        $this->assertSame('Monetaria', $monetario->etiquetaTipo());
        $this->assertSame('Euros', $monetario->etiquetaMoneda());
        $this->assertNull($bibliografico->etiquetaMoneda());
    }

    public function test_las_ayudas_distinguen_libros_articulos_y_dinero(): void
    {
        $bibliografico = RenglonDonacion::factory()->create();
        $articulo = RenglonDonacion::factory()->articulo()->create();
        $monetario = RenglonDonacion::factory()->monetario()->create();

        $this->assertTrue($bibliografico->esBibliografica());
        $this->assertTrue($bibliografico->llevaCantidad());

        $this->assertTrue($articulo->esArticulo());
        $this->assertTrue($articulo->llevaCantidad());

        $this->assertTrue($monetario->esMonetaria());
        $this->assertFalse($monetario->llevaCantidad());
    }

    public function test_las_reglas_del_modelo_limitan_cantidad_e_importe(): void
    {
        $reglas = RenglonDonacion::reglas();

        $this->assertContains('between:1,1000', $reglas['cantidad']);
        $this->assertContains('decimal:0,2', $reglas['monto']);
        $this->assertContains('gt:0', $reglas['monto']);
        $this->assertContains('required', $reglas['tipo']);
        $this->assertContains('required', $reglas['descripcion']);
        $this->assertContains('max:150', $reglas['autor']);
    }

    public function test_las_relaciones_resuelven_la_donacion(): void
    {
        $donante = Donante::factory()->create();
        $usuario = Usuario::factory()->create();
        $donacion = Donacion::factory()->create([
            'donante_id' => $donante->id,
            'registrado_por_id' => $usuario->id,
        ]);

        $renglon = RenglonDonacion::factory()->create(['donacion_id' => $donacion->id]);

        $this->assertInstanceOf(BelongsTo::class, $renglon->donacion());
        $this->assertInstanceOf(HasMany::class, $donacion->renglones());
        $this->assertTrue($renglon->donacion->is($donacion));
        $this->assertTrue($donacion->renglones->contains($renglon));
    }

    public function test_el_scope_bibliografico_filtra_por_tipo(): void
    {
        RenglonDonacion::factory()->create();
        RenglonDonacion::factory()->articulo()->create();
        RenglonDonacion::factory()->monetario()->create();

        $this->assertSame(1, RenglonDonacion::bibliograficos()->count());
        $this->assertSame(1, RenglonDonacion::porTipo(RenglonDonacion::TIPO_ARTICULOS)->count());
        $this->assertSame(3, RenglonDonacion::porTipo(null)->count());
    }
}
