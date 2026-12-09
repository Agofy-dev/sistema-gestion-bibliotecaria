<?php

declare(strict_types=1);

namespace Tests\Feature\Donaciones;

use App\Models\Donacion;
use App\Models\Donante;
use App\Models\RenglonDonacion;
use App\Models\Rol;
use App\Models\Usuario;
use App\Services\ServicioDonaciones;
use Database\Seeders\PermisoSeeder;
use Database\Seeders\RolPermisoSeeder;
use Database\Seeders\RolSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class DonacionRenglonesTest extends TestCase
{
    use RefreshDatabase;

    private function crearUsuarioConRol(string $roleKey): Usuario
    {
        $this->seed(RolSeeder::class);
        $this->seed(PermisoSeeder::class);
        $this->seed(RolPermisoSeeder::class);

        return Usuario::factory()->create([
            'rol_id' => Rol::porClave($roleKey)->id,
        ]);
    }

    /**
     * Donación mixta: un libro, artículos y dinero.
     *
     * @param array<string, mixed> $overrides
     * @return array<string, mixed>
     */
    private function datosMixtos(array $overrides = []): array
    {
        return array_merge([
            'donante_id' => Donante::factory()->create()->id,
            'recibida_en' => '2026-12-08',
            'observaciones' => 'Entrega en la recepción.',
            'renglones' => [
                [
                    'tipo' => RenglonDonacion::TIPO_BIBLIOGRAFICA,
                    'descripcion' => 'Cien años de soledad',
                    'autor' => 'Gabriel García Márquez',
                    'cantidad' => 2,
                ],
                [
                    'tipo' => RenglonDonacion::TIPO_ARTICULOS,
                    'descripcion' => 'Resmas de papel',
                    'cantidad' => 10,
                ],
                [
                    'tipo' => RenglonDonacion::TIPO_MONETARIA,
                    'descripcion' => 'Aporte en efectivo',
                    'monto' => '250.50',
                    'moneda' => Donacion::MONEDA_DOLARES,
                ],
            ],
        ], $overrides);
    }

    public function test_registra_una_donacion_con_varios_renglones_mixtos(): void
    {
        $bibliotecario = $this->crearUsuarioConRol('admin');
        $datos = $this->datosMixtos();

        $this->actingAs($bibliotecario)
            ->post('/donaciones', $datos)
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $donacion = Donacion::with('renglones')->firstOrFail();

        $this->assertSame(Donacion::ESTADO_RECIBIDA, $donacion->estado);
        $this->assertSame(Donacion::TIPO_BIBLIOGRAFICA, $donacion->tipo_donacion);
        $this->assertSame('Cien años de soledad', $donacion->descripcion);
        $this->assertNull($donacion->monto);
        $this->assertNull($donacion->moneda);
        $this->assertCount(3, $donacion->renglones);

        $monetario = $donacion->renglones->firstWhere('tipo', RenglonDonacion::TIPO_MONETARIA);
        $this->assertNotNull($monetario);
        $this->assertSame('250.50', $monetario->monto);
        $this->assertSame(Donacion::MONEDA_DOLARES, $monetario->moneda);
        $this->assertNull($monetario->cantidad);

        $articulo = $donacion->renglones->firstWhere('tipo', RenglonDonacion::TIPO_ARTICULOS);
        $this->assertSame(10, $articulo->cantidad);
        $this->assertNull($articulo->autor);
    }

    public function test_el_encabezado_toma_el_tipo_del_primer_renglon(): void
    {
        $bibliotecario = $this->crearUsuarioConRol('admin');

        $this->actingAs($bibliotecario)
            ->post('/donaciones', $this->datosMixtos([
                'renglones' => [
                    [
                        'tipo' => RenglonDonacion::TIPO_MONETARIA,
                        'descripcion' => 'Aporte principal',
                        'monto' => '100',
                        'moneda' => Donacion::MONEDA_BOLIVARES,
                    ],
                    [
                        'tipo' => RenglonDonacion::TIPO_BIBLIOGRAFICA,
                        'descripcion' => 'Atlas de anatomía',
                        'autor' => 'Frank Netter',
                        'cantidad' => 1,
                    ],
                ],
            ]))
            ->assertSessionHasNoErrors();

        $donacion = Donacion::firstOrFail();

        $this->assertSame(Donacion::TIPO_MONETARIA, $donacion->tipo_donacion);
        $this->assertSame('Aporte principal', $donacion->descripcion);
        $this->assertSame('100.00', $donacion->monto);
        $this->assertSame(Donacion::MONEDA_BOLIVARES, $donacion->moneda);
        $this->assertSame(2, $donacion->renglones()->count());
    }

    public function test_una_donacion_bibliografica_sin_titulo_falla(): void
    {
        $bibliotecario = $this->crearUsuarioConRol('admin');

        $this->actingAs($bibliotecario)
            ->post('/donaciones', $this->datosMixtos([
                'renglones' => [[
                    'tipo' => RenglonDonacion::TIPO_BIBLIOGRAFICA,
                    'autor' => 'Autora Anónima',
                    'cantidad' => 1,
                ]],
            ]))
            ->assertSessionHasErrors('renglones.0.descripcion');

        $this->assertDatabaseCount('donaciones', 0);
        $this->assertDatabaseCount('renglones_donacion', 0);
    }

    public function test_una_donacion_bibliografica_sin_autor_falla(): void
    {
        $bibliotecario = $this->crearUsuarioConRol('admin');

        $this->actingAs($bibliotecario)
            ->post('/donaciones', $this->datosMixtos([
                'renglones' => [[
                    'tipo' => RenglonDonacion::TIPO_BIBLIOGRAFICA,
                    'descripcion' => 'Obra sin autor',
                    'cantidad' => 1,
                ]],
            ]))
            ->assertSessionHasErrors('renglones.0.autor');
    }

    public function test_la_cantidad_de_articulos_debe_estar_entre_uno_y_mil(): void
    {
        $bibliotecario = $this->crearUsuarioConRol('admin');

        foreach ([0, 1001] as $cantidad) {
            $this->actingAs($bibliotecario)
                ->post('/donaciones', $this->datosMixtos([
                    'renglones' => [[
                        'tipo' => RenglonDonacion::TIPO_ARTICULOS,
                        'descripcion' => 'Cuadernos',
                        'cantidad' => $cantidad,
                    ]],
                ]))
                ->assertSessionHasErrors('renglones.0.cantidad');
        }

        $this->assertDatabaseCount('donaciones', 0);
    }

    public function test_la_donacion_monetaria_exige_monto_y_moneda(): void
    {
        $bibliotecario = $this->crearUsuarioConRol('admin');

        $this->actingAs($bibliotecario)
            ->post('/donaciones', $this->datosMixtos([
                'renglones' => [[
                    'tipo' => RenglonDonacion::TIPO_MONETARIA,
                    'descripcion' => 'Aporte sin datos',
                ]],
            ]))
            ->assertSessionHasErrors(['renglones.0.monto', 'renglones.0.moneda']);

        $this->assertDatabaseCount('donaciones', 0);
    }

    public function test_el_monto_admite_como_maximo_dos_decimales(): void
    {
        $bibliotecario = $this->crearUsuarioConRol('admin');

        $this->actingAs($bibliotecario)
            ->post('/donaciones', $this->datosMixtos([
                'renglones' => [[
                    'tipo' => RenglonDonacion::TIPO_MONETARIA,
                    'descripcion' => 'Aporte con tres decimales',
                    'monto' => '10.005',
                    'moneda' => Donacion::MONEDA_BOLIVARES,
                ]],
            ]))
            ->assertSessionHasErrors('renglones.0.monto');

        $this->assertDatabaseCount('donaciones', 0);
    }

    public function test_una_donacion_sin_renglones_falla(): void
    {
        $bibliotecario = $this->crearUsuarioConRol('admin');

        $this->actingAs($bibliotecario)
            ->post('/donaciones', $this->datosMixtos(['renglones' => []]))
            ->assertSessionHasErrors('renglones');

        $this->assertDatabaseCount('donaciones', 0);
    }

    public function test_el_donante_sigue_siendo_obligatorio(): void
    {
        $bibliotecario = $this->crearUsuarioConRol('admin');
        $datos = $this->datosMixtos();
        unset($datos['donante_id']);

        $this->actingAs($bibliotecario)
            ->post('/donaciones', $datos)
            ->assertSessionHasErrors('donante_id');

        $this->assertDatabaseCount('donaciones', 0);
    }

    public function test_el_payload_antiguo_sigue_funcionando_con_un_renglon_equivalente(): void
    {
        $bibliotecario = $this->crearUsuarioConRol('admin');
        $donante = Donante::factory()->create();

        $this->actingAs($bibliotecario)
            ->post('/donaciones', [
                'donante_id' => $donante->id,
                'tipo_donacion' => Donacion::TIPO_ARTICULOS,
                'recibida_en' => '2026-12-08',
                'descripcion' => 'Material de oficina donado.',
                'observaciones' => null,
            ])
            ->assertSessionHasNoErrors();

        $donacion = Donacion::with('renglones')->firstOrFail();

        $this->assertCount(1, $donacion->renglones);

        $renglon = $donacion->renglones->first();
        $this->assertSame(Donacion::TIPO_ARTICULOS, $renglon->tipo);
        $this->assertSame('Material de oficina donado.', $renglon->descripcion);
        $this->assertSame(1, $renglon->cantidad);
        $this->assertNull($renglon->monto);
        $this->assertNull($renglon->moneda);
    }

    public function test_el_director_acepta_o_rechaza_la_donacion_completa(): void
    {
        $bibliotecario = $this->crearUsuarioConRol('admin');
        $director = $this->crearUsuarioConRol('super_admin');

        $this->actingAs($bibliotecario)
            ->post('/donaciones', $this->datosMixtos())
            ->assertSessionHasNoErrors();

        $aceptada = Donacion::firstOrFail();
        $renglonesOriginales = $aceptada->renglones()->pluck('id')->all();

        $this->actingAs($director)
            ->patch("/donaciones/{$aceptada->id}/decidir", [
                'decision' => Donacion::ESTADO_ACEPTADA,
                'observaciones_decision' => 'Cumple los criterios.',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(Donacion::ESTADO_ACEPTADA, $aceptada->fresh()->estado);
        $this->assertSame($renglonesOriginales, $aceptada->renglones()->pluck('id')->all());

        $this->actingAs($bibliotecario)
            ->post('/donaciones', $this->datosMixtos())
            ->assertSessionHasNoErrors();

        $rechazada = Donacion::orderByDesc('id')->firstOrFail();

        $this->actingAs($director)
            ->patch("/donaciones/{$rechazada->id}/decidir", [
                'decision' => Donacion::ESTADO_RECHAZADA,
                'observaciones_decision' => 'No se ajusta al perfil de la colección.',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(Donacion::ESTADO_RECHAZADA, $rechazada->fresh()->estado);
    }

    public function test_aceptadas_bibliograficas_incluye_donaciones_mixtas_con_renglon_bibliografico(): void
    {
        $donante = Donante::factory()->create();
        $usuario = Usuario::factory()->create();

        $mixta = Donacion::factory()->aceptada()->create([
            'donante_id' => $donante->id,
            'registrado_por_id' => $usuario->id,
            'tipo_donacion' => Donacion::TIPO_ARTICULOS,
            'descripcion' => 'Mezcla con libros.',
        ]);
        RenglonDonacion::factory()->articulo()->create(['donacion_id' => $mixta->id]);
        RenglonDonacion::factory()->bibliografico()->create(['donacion_id' => $mixta->id]);

        $monetaria = Donacion::factory()->monetaria()->aceptada()->create([
            'donante_id' => $donante->id,
            'registrado_por_id' => $usuario->id,
        ]);
        RenglonDonacion::factory()->monetario()->create(['donacion_id' => $monetaria->id]);

        $legacy = Donacion::factory()->aceptada()->create([
            'donante_id' => $donante->id,
            'registrado_por_id' => $usuario->id,
            'tipo_donacion' => Donacion::TIPO_BIBLIOGRAFICA,
        ]);

        $resultado = Donacion::aceptadasBibliograficas()->pluck('id')->all();

        $this->assertContains($mixta->id, $resultado);
        $this->assertContains($legacy->id, $resultado);
        $this->assertNotContains($monetaria->id, $resultado);
    }

    public function test_el_servicio_rechaza_renglones_invalidos_sin_persistir(): void
    {
        $bibliotecario = $this->crearUsuarioConRol('admin');
        $servicio = app(ServicioDonaciones::class);

        try {
            $servicio->registrar([
                'donante_id' => Donante::factory()->create()->id,
                'recibida_en' => '2026-12-08',
                'renglones' => [[
                    'tipo' => RenglonDonacion::TIPO_MONETARIA,
                    'descripcion' => 'Aporte inválido',
                    'monto' => '0',
                    'moneda' => Donacion::MONEDA_BOLIVARES,
                ]],
            ], (int) $bibliotecario->id);

            $this->fail('El servicio debió rechazar el renglón monetario sin importe válido.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('renglones.0.monto', $exception->errors());
        }

        $this->assertDatabaseCount('donaciones', 0);
        $this->assertDatabaseCount('renglones_donacion', 0);
    }

    public function test_el_servicio_exige_al_menos_un_renglon(): void
    {
        $bibliotecario = $this->crearUsuarioConRol('admin');
        $servicio = app(ServicioDonaciones::class);

        $this->expectException(ValidationException::class);

        $servicio->registrar([
            'donante_id' => Donante::factory()->create()->id,
            'recibida_en' => '2026-12-08',
            'renglones' => [],
        ], (int) $bibliotecario->id);
    }

    public function test_el_servicio_exige_un_donante_existente(): void
    {
        $bibliotecario = $this->crearUsuarioConRol('admin');
        $servicio = app(ServicioDonaciones::class);

        $this->expectException(ValidationException::class);

        $servicio->registrar([
            'recibida_en' => '2026-12-08',
            'renglones' => [[
                'tipo' => RenglonDonacion::TIPO_ARTICULOS,
                'descripcion' => 'Cuadernos',
                'cantidad' => 1,
            ]],
        ], (int) $bibliotecario->id);
    }

    public function test_el_servicio_conserva_el_payload_antiguo(): void
    {
        $bibliotecario = $this->crearUsuarioConRol('admin');
        $servicio = app(ServicioDonaciones::class);

        $donacion = $servicio->registrar([
            'donante_id' => Donante::factory()->create()->id,
            'tipo_donacion' => Donacion::TIPO_MONETARIA,
            'recibida_en' => '2026-12-08',
            'descripcion' => 'Aporte directo.',
            'monto' => '99.90',
            'moneda' => Donacion::MONEDA_EUROS,
        ], (int) $bibliotecario->id);

        $this->assertCount(1, $donacion->renglones);
        $this->assertSame('99.90', $donacion->renglones->first()->monto);
        $this->assertSame('99.90', $donacion->monto);
    }
}
