<?php

declare(strict_types=1);

namespace Tests\Feature\Schema;

use App\Models\Libro;
use App\Models\Ejemplar;
use App\Models\Donacion;
use App\Models\Donante;
use App\Models\Incidencia;
use App\Models\Inspeccion;
use App\Models\Lectura;
use App\Models\Rol;
use App\Models\Sancion;
use App\Models\ReglaSancion;
use App\Models\RenglonDonacion;
use App\Models\Usuario;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * F7-T3 · Los 11 dominios y las acciones referenciales se validan en la base.
 *
 * @group pgsql
 */
class PostgresIntegrityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('Los CHECK y las FK estrictas solo se prueban en PostgreSQL.');
        }
    }

    private function assertSqlState(string $expected, callable $callback): void
    {
        try {
            // Transacción anidada = savepoint: PostgreSQL aborta la sentencia
            // que viola un CHECK, y sin el savepoint la transacción externa de
            // la prueba quedaría inutilizable para las siguientes aserciones.
            DB::transaction(static function () use ($callback): void {
                $callback();
            });
            $this->fail("Se esperaba SQLSTATE {$expected}, pero la operación fue aceptada.");
        } catch (QueryException $exception) {
            $this->assertSame(
                $expected,
                $exception->errorInfo[0] ?? null,
                $exception->getMessage()
            );
        }
    }

    public function test_roles_name_rejects_unknown_values(): void
    {
        $this->assertSqlState('23514', function (): void {
            DB::table('roles')->insert(['nombre' => 'invitado']);
        });
    }

    public function test_users_status_rejects_unknown_values(): void
    {
        $user = Usuario::factory()->create();

        $this->assertSqlState('23514', function () use ($user): void {
            DB::table('usuarios')->where('id', $user->id)->update(['estado' => 'PENDIENTE']);
        });
    }

    public function test_ejemplares_estado_operativo_rechaza_valores_desconocidos(): void
    {
        $ejemplar = Ejemplar::factory()->create();

        $this->assertSqlState('23514', function () use ($ejemplar): void {
            DB::table('ejemplares')->where('id', $ejemplar->id)->update(['estado_operativo' => 'EXTRAVIADO']);
        });
    }

    public function test_donations_type_rejects_unknown_values(): void
    {
        $donacion = Donacion::factory()->create();

        $this->assertSqlState('23514', function () use ($donacion): void {
            DB::table('donaciones')->where('id', $donacion->id)->update(['tipo_donacion' => 'ESPECIE']);
        });
    }

    public function test_donations_status_rejects_unknown_values(): void
    {
        $donacion = Donacion::factory()->create();

        $this->assertSqlState('23514', function () use ($donacion): void {
            DB::table('donaciones')->where('id', $donacion->id)->update(['estado' => 'REVISION']);
        });
    }

    public function test_donations_currency_rejects_unknown_values(): void
    {
        $donacion = Donacion::factory()->create();

        $this->assertSqlState('23514', function () use ($donacion): void {
            DB::table('donaciones')->where('id', $donacion->id)->update(['moneda' => 'PESOS']);
        });
    }

    public function test_monetary_donations_require_amount(): void
    {
        $donacion = Donacion::factory()->create();

        $this->assertSqlState('23514', function () use ($donacion): void {
            DB::table('donaciones')->where('id', $donacion->id)->update([
                'tipo_donacion' => Donacion::TIPO_MONETARIA,
                'monto' => null,
                'moneda' => Donacion::MONEDA_BOLIVARES,
            ]);
        });
    }

    public function test_monetary_donations_require_currency(): void
    {
        $donacion = Donacion::factory()->create();

        $this->assertSqlState('23514', function () use ($donacion): void {
            DB::table('donaciones')->where('id', $donacion->id)->update([
                'tipo_donacion' => Donacion::TIPO_MONETARIA,
                'monto' => 100,
                'moneda' => null,
            ]);
        });
    }

    public function test_non_monetary_donations_reject_amount_and_currency(): void
    {
        $donacion = Donacion::factory()->create();

        $this->assertSqlState('23514', function () use ($donacion): void {
            DB::table('donaciones')->where('id', $donacion->id)->update(['monto' => 100]);
        });
    }

    public function test_renglones_de_donacion_rechazan_tipos_desconocidos(): void
    {
        $renglon = RenglonDonacion::factory()->create();

        $this->assertSqlState('23514', function () use ($renglon): void {
            DB::table('renglones_donacion')->where('id', $renglon->id)->update(['tipo' => 'ESPECIE']);
        });
    }

    public function test_renglones_de_donacion_limitan_la_cantidad_a_mil(): void
    {
        $renglon = RenglonDonacion::factory()->create();

        foreach ([0, 1001] as $cantidad) {
            $this->assertSqlState('23514', function () use ($renglon, $cantidad): void {
                DB::table('renglones_donacion')->where('id', $renglon->id)->update(['cantidad' => $cantidad]);
            });
        }
    }

    public function test_renglones_monetarios_exigen_importe_y_moneda(): void
    {
        $renglon = RenglonDonacion::factory()->monetario()->create();

        $this->assertSqlState('23514', function () use ($renglon): void {
            DB::table('renglones_donacion')->where('id', $renglon->id)->update(['monto' => null]);
        });

        $this->assertSqlState('23514', function () use ($renglon): void {
            DB::table('renglones_donacion')->where('id', $renglon->id)->update(['moneda' => null]);
        });
    }

    public function test_renglones_no_monetarios_rechazan_importe_y_moneda(): void
    {
        $renglon = RenglonDonacion::factory()->create();

        $this->assertSqlState('23514', function () use ($renglon): void {
            DB::table('renglones_donacion')->where('id', $renglon->id)->update([
                'monto' => 100,
                'moneda' => Donacion::MONEDA_BOLIVARES,
            ]);
        });
    }

    public function test_inspections_result_rejects_unknown_values(): void
    {
        $inspection = Inspeccion::factory()->create();

        $this->assertSqlState('23514', function () use ($inspection): void {
            DB::table('inspecciones')->where('id', $inspection->id)->update(['resultado' => 'REGULAR']);
        });
    }

    public function test_estado_de_incidencias_rechaza_valores_desconocidos(): void
    {
        $incident = Incidencia::factory()->create();

        $this->assertSqlState('23514', function () use ($incident): void {
            DB::table('incidencias')->where('id', $incident->id)->update(['estado' => 'ARCHIVADA']);
        });
    }

    public function test_sanction_rules_severity_rejects_unknown_values(): void
    {
        $rule = ReglaSancion::factory()->create();

        $this->assertSqlState('23514', function () use ($rule): void {
            DB::table('reglas_sancion')->where('id', $rule->id)->update(['gravedad' => 'BAJX']);
        });
    }

    public function test_sanction_rules_measure_type_rejects_unknown_values(): void
    {
        $rule = ReglaSancion::factory()->create();

        $this->assertSqlState('23514', function () use ($rule): void {
            DB::table('reglas_sancion')->where('id', $rule->id)->update(['tipo_medida' => 'EXPULSION']);
        });
    }

    public function test_sanction_rules_duration_only_exists_for_temporary_suspension(): void
    {
        $rule = ReglaSancion::factory()->create();

        $this->assertSqlState('23514', function () use ($rule): void {
            DB::table('reglas_sancion')->where('id', $rule->id)->update(['dias_duracion' => 10]);
        });
    }

    public function test_estado_de_sanciones_rechaza_valores_desconocidos(): void
    {
        $sanction = Sancion::factory()->create();

        $this->assertSqlState('23514', function () use ($sanction): void {
            DB::table('sanciones')->where('id', $sanction->id)->update(['estado' => 'ARCHIVADA']);
        });
    }

    public function test_vence_en_solo_existe_para_suspension_temporal(): void
    {
        $sanction = Sancion::factory()->create();

        $this->assertSqlState('23514', function () use ($sanction): void {
            DB::table('sanciones')->where('id', $sanction->id)->update(['vence_en' => now()->addDays(10)]);
        });
    }

    public function test_sanciones_cerradas_exigen_metadatos_de_cierre(): void
    {
        $sanction = Sancion::factory()->create();

        $this->assertSqlState('23514', function () use ($sanction): void {
            DB::table('sanciones')->where('id', $sanction->id)->update(['estado' => Sancion::ESTADO_CUMPLIDA]);
        });
    }

    public function test_a_sanction_needs_a_unique_incident(): void
    {
        $sanction = Sancion::factory()->create();

        $this->assertSqlState('23505', function () use ($sanction): void {
            Sancion::factory()
                ->paraIncidencia(Incidencia::query()->findOrFail($sanction->incidencia_id))
                ->create();
        });
    }

    public function test_reading_history_prevents_deletion(): void
    {
        $reading = Lectura::factory()->create();
        Inspeccion::factory()->create(['lectura_id' => $reading->id]);

        $this->assertSqlState('23503', function () use ($reading): void {
            DB::table('lecturas')->where('id', $reading->id)->delete();
        });
    }

    public function test_a_book_with_copies_cannot_be_deleted(): void
    {
        $ejemplar = Ejemplar::factory()->create();
        $libro = Libro::query()->findOrFail($ejemplar->libro_id);

        $this->assertSqlState('23503', function () use ($libro): void {
            DB::table('libros')->where('id', $libro->id)->delete();
        });
    }

    public function test_a_role_with_users_cannot_be_deleted(): void
    {
        $user = Usuario::factory()->create();
        $role = Rol::query()->findOrFail($user->rol_id);

        $this->assertSqlState('23503', function () use ($role): void {
            DB::table('roles')->where('id', $role->id)->delete();
        });
    }

    public function test_a_donor_with_donations_cannot_be_deleted(): void
    {
        $donacion = Donacion::factory()->create();
        $donante = Donante::query()->findOrFail($donacion->donante_id);

        $this->assertSqlState('23503', function () use ($donante): void {
            DB::table('donantes')->where('id', $donante->id)->delete();
        });
    }
}
