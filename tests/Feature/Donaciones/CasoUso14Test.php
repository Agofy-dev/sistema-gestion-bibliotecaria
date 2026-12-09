<?php

declare(strict_types=1);

namespace Tests\Feature\Donaciones;

use App\Models\Donacion;
use App\Models\Donante;
use App\Models\Ejemplar;
use App\Models\Libro;
use App\Models\Rol;
use App\Models\Usuario;
use Database\Seeders\PermisoSeeder;
use Database\Seeders\RolPermisoSeeder;
use Database\Seeders\RolSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class CasoUso14Test extends TestCase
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
     * @return array<string, mixed>
     */
    private function datosDonacion(array $overrides = []): array
    {
        return array_merge([
            'donante_id' => Donante::factory()->create()->id,
            'tipo_donacion' => Donacion::TIPO_BIBLIOGRAFICA,
            'recibida_en' => '2026-11-30',
            'descripcion' => 'Lote de libros donados.',
            'observaciones' => 'Entrega en la recepción.',
        ], $overrides);
    }

    public function test_los_invitados_son_redirigidos_al_login(): void
    {
        $this->get('/donaciones')->assertRedirect('/login');
    }

    public function test_el_lector_no_puede_acceder_al_modulo(): void
    {
        $lector = $this->crearUsuarioConRol('lector');
        $donacion = Donacion::factory()->create();

        $this->actingAs($lector)->get('/donaciones')->assertForbidden();
        $this->actingAs($lector)->post('/donaciones', $this->datosDonacion())->assertForbidden();
        $this->actingAs($lector)
            ->patch("/donaciones/{$donacion->id}/decidir", ['decision' => Donacion::ESTADO_ACEPTADA])
            ->assertForbidden();

        $this->assertDatabaseCount('donaciones', 1);
        $this->assertSame(Donacion::ESTADO_RECIBIDA, $donacion->fresh()->estado);
    }

    public function test_el_bibliotecario_registra_una_donacion_como_recibida(): void
    {
        $bibliotecario = $this->crearUsuarioConRol('admin');
        $donante = Donante::factory()->create();

        $response = $this->actingAs($bibliotecario)
            ->post('/donaciones', $this->datosDonacion(['donante_id' => $donante->id]));

        $response->assertSessionHasNoErrors()->assertRedirect();

        $donacion = Donacion::firstOrFail();

        $this->assertSame(Donacion::ESTADO_RECIBIDA, $donacion->estado);
        $this->assertSame($bibliotecario->id, $donacion->registrado_por_id);
        $this->assertSame($donante->id, $donacion->donante_id);
        $this->assertNull($donacion->decidido_por_id);
        $this->assertNull($donacion->decidida_en);
    }

    public function test_el_bibliotecario_no_puede_decidir_una_donacion(): void
    {
        $bibliotecario = $this->crearUsuarioConRol('admin');
        $donacion = Donacion::factory()->create();

        $this->actingAs($bibliotecario)
            ->patch("/donaciones/{$donacion->id}/decidir", [
                'decision' => Donacion::ESTADO_ACEPTADA,
            ])
            ->assertForbidden();

        $this->assertSame(Donacion::ESTADO_RECIBIDA, $donacion->fresh()->estado);
        $this->assertNull($donacion->fresh()->decidida_en);
    }

    public function test_el_director_puede_aceptar_una_donacion(): void
    {
        $director = $this->crearUsuarioConRol('super_admin');
        $donacion = Donacion::factory()->create();

        $response = $this->actingAs($director)
            ->patch("/donaciones/{$donacion->id}/decidir", [
                'decision' => Donacion::ESTADO_ACEPTADA,
                'observaciones_decision' => 'Cumple los criterios.',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('donaciones.mostrar', $donacion));

        $donacion->refresh();

        $this->assertSame(Donacion::ESTADO_ACEPTADA, $donacion->estado);
        $this->assertSame($director->id, $donacion->decidido_por_id);
        $this->assertNotNull($donacion->decidida_en);
        $this->assertSame('Cumple los criterios.', $donacion->observaciones_decision);
        $this->assertGreaterThan(0, Activity::where('subject_type', Donacion::class)->where('subject_id', $donacion->id)->count());
    }

    public function test_el_rechazo_exige_justificacion(): void
    {
        $director = $this->crearUsuarioConRol('super_admin');
        $donacion = Donacion::factory()->create();

        $this->actingAs($director)
            ->patch("/donaciones/{$donacion->id}/decidir", [
                'decision' => Donacion::ESTADO_RECHAZADA,
            ])
            ->assertSessionHasErrors('observaciones_decision');

        $this->assertSame(Donacion::ESTADO_RECIBIDA, $donacion->fresh()->estado);
    }

    public function test_el_director_puede_rechazar_con_justificacion(): void
    {
        $director = $this->crearUsuarioConRol('super_admin');
        $donacion = Donacion::factory()->create();

        $this->actingAs($director)
            ->patch("/donaciones/{$donacion->id}/decidir", [
                'decision' => Donacion::ESTADO_RECHAZADA,
                'observaciones_decision' => 'Material fuera del alcance institucional.',
            ])
            ->assertSessionHasNoErrors();

        $donacion->refresh();

        $this->assertSame(Donacion::ESTADO_RECHAZADA, $donacion->estado);
        $this->assertSame('Material fuera del alcance institucional.', $donacion->observaciones_decision);
    }

    public function test_una_donacion_no_puede_decidirse_dos_veces(): void
    {
        $director = $this->crearUsuarioConRol('super_admin');
        $donacion = Donacion::factory()->aceptada()->create();

        $this->actingAs($director)
            ->patch("/donaciones/{$donacion->id}/decidir", [
                'decision' => Donacion::ESTADO_RECHAZADA,
                'observaciones_decision' => 'Intento de segunda decisión.',
            ])
            ->assertStatus(422);

        $this->assertSame(Donacion::ESTADO_ACEPTADA, $donacion->fresh()->estado);
    }

    public function test_el_tipo_de_donacion_debe_ser_un_valor_valido_del_dominio(): void
    {
        $bibliotecario = $this->crearUsuarioConRol('admin');

        $this->actingAs($bibliotecario)
            ->post('/donaciones', $this->datosDonacion([
                'tipo_donacion' => 'ESPECIE',
            ]))
            ->assertSessionHasErrors('tipo_donacion');

        $this->assertDatabaseCount('donaciones', 0);
    }

    public function test_la_donacion_monetaria_exige_importe_y_moneda(): void
    {
        $bibliotecario = $this->crearUsuarioConRol('admin');

        $this->actingAs($bibliotecario)
            ->post('/donaciones', $this->datosDonacion([
                'tipo_donacion' => Donacion::TIPO_MONETARIA,
                'descripcion' => 'Aporte en efectivo.',
            ]))
            ->assertSessionHasErrors(['monto', 'moneda']);

        $this->assertDatabaseCount('donaciones', 0);
    }

    public function test_el_importe_monetario_debe_ser_positivo_y_la_moneda_valida(): void
    {
        $bibliotecario = $this->crearUsuarioConRol('admin');

        $this->actingAs($bibliotecario)
            ->post('/donaciones', $this->datosDonacion([
                'tipo_donacion' => Donacion::TIPO_MONETARIA,
                'monto' => 0,
                'moneda' => 'PESOS',
            ]))
            ->assertSessionHasErrors(['monto', 'moneda']);
    }

    public function test_la_donacion_monetaria_se_guarda_con_importe_y_moneda(): void
    {
        $bibliotecario = $this->crearUsuarioConRol('admin');

        $this->actingAs($bibliotecario)
            ->post('/donaciones', $this->datosDonacion([
                'tipo_donacion' => Donacion::TIPO_MONETARIA,
                'monto' => '1250.75',
                'moneda' => Donacion::MONEDA_DOLARES,
            ]))
            ->assertSessionHasNoErrors();

        $donacion = Donacion::firstOrFail();

        $this->assertTrue($donacion->esMonetaria());
        $this->assertSame('1250.75', $donacion->monto);
        $this->assertSame(Donacion::MONEDA_DOLARES, $donacion->moneda);
    }

    public function test_la_donacion_no_monetaria_descarta_importe_y_moneda(): void
    {
        $bibliotecario = $this->crearUsuarioConRol('admin');

        $this->actingAs($bibliotecario)
            ->post('/donaciones', $this->datosDonacion([
                'monto' => 100,
                'moneda' => Donacion::MONEDA_BOLIVARES,
            ]))
            ->assertSessionHasNoErrors();

        $donacion = Donacion::firstOrFail();

        $this->assertNull($donacion->monto);
        $this->assertNull($donacion->moneda);
    }

    public function test_el_bibliotecario_puede_ver_el_listado_y_el_formulario_de_alta(): void
    {
        $bibliotecario = $this->crearUsuarioConRol('admin');
        Donacion::factory()->create();

        $this->actingAs($bibliotecario)
            ->get('/donaciones')
            ->assertOk()
            ->assertSee('Gestión de donaciones');

        $this->actingAs($bibliotecario)
            ->get('/donaciones/crear')
            ->assertOk()
            ->assertSee('Registrar donación')
            ->assertSee('Monetaria')
            ->assertSee('Renglones de la donación')
            ->assertSee('Agregar renglón')
            ->assertSee('Título de la obra');
    }

    public function test_el_formulario_de_alta_conserva_los_renglones_y_sus_errores(): void
    {
        $bibliotecario = $this->crearUsuarioConRol('admin');
        $donante = Donante::factory()->create();

        $this->actingAs($bibliotecario)
            ->post('/donaciones', [
                'donante_id' => $donante->id,
                'recibida_en' => '2026-12-08',
                'renglones' => [[
                    'tipo' => Donacion::TIPO_BIBLIOGRAFICA,
                    'descripcion' => 'Obra sin autor',
                    'autor' => '',
                    'cantidad' => 2,
                ]],
            ])
            ->assertSessionHasErrors('renglones.0.autor');

        $this->actingAs($bibliotecario)
            ->get('/donaciones/crear')
            ->assertOk()
            ->assertSee('Obra sin autor', false)
            ->assertSee('renglones[${indice}][descripcion]', false);
    }

    public function test_el_detalle_muestra_la_tabla_de_renglones(): void
    {
        $bibliotecario = $this->crearUsuarioConRol('admin');
        $donante = Donante::factory()->create();

        $this->actingAs($bibliotecario)
            ->post('/donaciones', [
                'donante_id' => $donante->id,
                'recibida_en' => '2026-12-08',
                'renglones' => [
                    [
                        'tipo' => Donacion::TIPO_BIBLIOGRAFICA,
                        'descripcion' => 'Cien años de soledad',
                        'autor' => 'Gabriel García Márquez',
                        'cantidad' => 2,
                    ],
                    [
                        'tipo' => Donacion::TIPO_ARTICULOS,
                        'descripcion' => 'Resmas de papel',
                        'cantidad' => 10,
                    ],
                    [
                        'tipo' => Donacion::TIPO_MONETARIA,
                        'descripcion' => 'Aporte en efectivo',
                        'monto' => '1250.50',
                        'moneda' => Donacion::MONEDA_DOLARES,
                    ],
                ],
            ])
            ->assertSessionHasNoErrors();

        $donacion = Donacion::firstOrFail();

        $this->actingAs($bibliotecario)
            ->get("/donaciones/{$donacion->id}")
            ->assertOk()
            ->assertSee('Renglones de la donación')
            ->assertSee('Cien años de soledad')
            ->assertSee('Gabriel García Márquez')
            ->assertSee('Resmas de papel')
            ->assertSee('Aporte en efectivo')
            ->assertSee('1.250,50')
            ->assertSee('Dólares');
    }

    public function test_el_listado_resume_los_renglones_y_el_total_monetario(): void
    {
        $bibliotecario = $this->crearUsuarioConRol('admin');
        $donante = Donante::factory()->create(['nombre' => 'Donante Resumen Renglones']);

        $this->actingAs($bibliotecario)
            ->post('/donaciones', [
                'donante_id' => $donante->id,
                'recibida_en' => '2026-12-08',
                'renglones' => [
                    [
                        'tipo' => Donacion::TIPO_BIBLIOGRAFICA,
                        'descripcion' => 'Atlas de anatomía',
                        'autor' => 'Frank Netter',
                        'cantidad' => 1,
                    ],
                    [
                        'tipo' => Donacion::TIPO_MONETARIA,
                        'descripcion' => 'Aporte para estanterías',
                        'monto' => '250.50',
                        'moneda' => Donacion::MONEDA_DOLARES,
                    ],
                ],
            ])
            ->assertSessionHasNoErrors();

        $this->actingAs($bibliotecario)
            ->get('/donaciones')
            ->assertOk()
            ->assertSee('Donante Resumen Renglones')
            ->assertSee('renglones:')
            ->assertSee('Bibliográfica, Monetaria')
            ->assertSee('250,50')
            ->assertSee('Dólares');
    }

    public function test_el_lector_no_puede_ver_el_alta_ni_el_detalle(): void
    {
        $lector = $this->crearUsuarioConRol('lector');
        $donacion = Donacion::factory()->create();

        $this->actingAs($lector)->get('/donaciones/crear')->assertForbidden();
        $this->actingAs($lector)->get("/donaciones/{$donacion->id}")->assertForbidden();
    }

    public function test_el_director_ve_el_formulario_de_decision_en_una_donacion_pendiente(): void
    {
        $director = $this->crearUsuarioConRol('super_admin');
        $donante = Donante::factory()->create(['nombre' => 'Donante Pendiente QA']);
        $donacion = Donacion::factory()->create(['donante_id' => $donante->id]);

        $this->actingAs($director)
            ->get("/donaciones/{$donacion->id}")
            ->assertOk()
            ->assertSee('Donante Pendiente QA')
            ->assertSee('Registrar decisión')
            ->assertSee('Detalle de la donación');
    }

    public function test_el_bibliotecario_no_ve_el_formulario_de_decision(): void
    {
        $bibliotecario = $this->crearUsuarioConRol('admin');
        $donacion = Donacion::factory()->create();

        $this->actingAs($bibliotecario)
            ->get("/donaciones/{$donacion->id}")
            ->assertOk()
            ->assertDontSee('Registrar decisión')
            ->assertSee('pendiente de la decisión del Director');
    }

    public function test_el_listado_filtra_por_estado_tipo_y_busqueda(): void
    {
        $bibliotecario = $this->crearUsuarioConRol('admin');

        $donantePendiente = Donante::factory()->create(['nombre' => 'Donante Filtro Poesía']);
        $pendiente = Donacion::factory()->create([
            'donante_id' => $donantePendiente->id,
            'tipo_donacion' => Donacion::TIPO_BIBLIOGRAFICA,
            'descripcion' => 'Lote de poesía venezolana.',
        ]);

        $donanteAceptado = Donante::factory()->create(['nombre' => 'Donante Filtro Monetario']);
        $aceptada = Donacion::factory()->monetaria()->aceptada()->create([
            'donante_id' => $donanteAceptado->id,
            'descripcion' => 'Aporte para nuevas estanterías.',
        ]);

        $this->actingAs($bibliotecario)
            ->get('/donaciones?estado='.Donacion::ESTADO_RECIBIDA)
            ->assertOk()
            ->assertSee('Donante Filtro Poesía')
            ->assertDontSee('Donante Filtro Monetario');

        $this->actingAs($bibliotecario)
            ->get('/donaciones?tipo_donacion='.Donacion::TIPO_MONETARIA)
            ->assertOk()
            ->assertSee('Donante Filtro Monetario')
            ->assertDontSee('Donante Filtro Poesía');

        $this->actingAs($bibliotecario)
            ->get('/donaciones?search='.urlencode('poesía'))
            ->assertOk()
            ->assertSee('Donante Filtro Poesía')
            ->assertDontSee('Donante Filtro Monetario');

        $this->actingAs($bibliotecario)
            ->get('/donaciones?search='.urlencode('Donante Filtro Monetario'))
            ->assertOk()
            ->assertSee('Donante Filtro Monetario')
            ->assertDontSee('Donante Filtro Poesía');

        $this->assertNotSame($pendiente->id, $aceptada->id);
    }

    public function test_el_listado_pagina_quince_registros_por_pagina(): void
    {
        $bibliotecario = $this->crearUsuarioConRol('admin');
        Donacion::factory()->count(16)->create();

        $this->actingAs($bibliotecario)
            ->get('/donaciones')
            ->assertOk()
            ->assertViewHas('donaciones', function ($paginator): bool {
                return $paginator->perPage() === 15 && $paginator->total() === 16;
            });
    }

    public function test_el_ejemplar_vinculado_es_visible_en_el_detalle_de_la_donacion(): void
    {
        $director = $this->crearUsuarioConRol('super_admin');
        $donacion = Donacion::factory()->aceptada()->create();
        $libro = Libro::factory()->create(['titulo' => 'Obra Donada Única']);
        Ejemplar::factory()->desdeDonacion($donacion)->create([
            'libro_id' => $libro->id,
            'cota' => 'DON-0001',
        ]);

        $this->actingAs($director)
            ->get("/donaciones/{$donacion->id}")
            ->assertOk()
            ->assertSee('Obra Donada Única')
            ->assertDontSee('Sin ejemplares vinculados');
    }

    public function test_la_donacion_no_expone_rutas_de_edicion_actualizacion_ni_eliminacion(): void
    {
        $this->assertFalse(Route::has('donaciones.editar'));
        $this->assertFalse(Route::has('donaciones.actualizar'));
        $this->assertFalse(Route::has('donaciones.eliminar'));
    }

    public function test_el_donante_debe_existir_y_estar_activo(): void
    {
        $bibliotecario = $this->crearUsuarioConRol('admin');
        $donanteEliminado = Donante::factory()->create();
        $donanteEliminado->delete();

        $this->actingAs($bibliotecario)
            ->post('/donaciones', $this->datosDonacion(['donante_id' => 999999]))
            ->assertSessionHasErrors('donante_id');

        $this->actingAs($bibliotecario)
            ->post('/donaciones', $this->datosDonacion(['donante_id' => $donanteEliminado->id]))
            ->assertSessionHasErrors('donante_id');

        $this->assertDatabaseCount('donaciones', 0);
    }
}
