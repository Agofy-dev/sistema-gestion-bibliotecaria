<?php

declare(strict_types=1);

namespace Tests\Feature\Schema;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Auditoría automática esquema ↔ glosario español (F1).
 *
 * Fuente canónica: `docs/refactor-espanol/GLOSARIO.md` y
 * `docs/rewrite/informes/schema-final.sql`, traducidos en F1.
 *
 * Diferencias permitidas (extensiones aprobadas en ADR-0001):
 *   D1 · `deleted_at` en entidades de negocio.
 *   D2 · `libros.imagen_portada` y `ejemplares.cota`.
 */
class SchemaAlignmentTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Columnas del glosario, sin extensiones aprobadas.
     *
     * @var array<string, array<int, string>>
     */
    private const TABLES = [
        'roles' => ['id', 'nombre', 'descripcion', 'created_at', 'updated_at'],
        'permisos' => ['id', 'codigo', 'descripcion', 'created_at', 'updated_at'],
        'rol_permiso' => ['rol_id', 'permiso_id'],
        'usuarios' => [
            'id', 'primer_nombre', 'segundo_nombre', 'primer_apellido', 'segundo_apellido',
            'cedula', 'telefono', 'foto', 'email', 'email_verified_at', 'password', 'remember_token',
            'estado', 'rol_id', 'created_at', 'updated_at',
        ],
        'autores' => ['id', 'nombre', 'created_at', 'updated_at'],
        'categorias_libro' => ['id', 'nombre', 'descripcion', 'created_at', 'updated_at'],
        'colecciones_libro' => ['id', 'nombre', 'descripcion', 'created_at', 'updated_at'],
        'libros' => [
            'id', 'titulo', 'edicion', 'ciudad_publicacion', 'editorial',
            'anio_publicacion', 'numero_paginas', 'volumen', 'isbn', 'observaciones',
            'codigo_dewey_cutter', 'created_at', 'updated_at',
        ],
        'autor_libro' => ['libro_id', 'autor_id'],
        'libro_categoria' => ['libro_id', 'categoria_libro_id'],
        'libro_coleccion' => ['libro_id', 'coleccion_libro_id'],
        'ejemplares' => [
            'id', 'libro_id', 'es_restringido', 'estado_operativo',
            'donacion_id', 'created_at', 'updated_at',
        ],
        'donantes' => ['id', 'tipo_donante', 'nombre', 'telefono', 'correo', 'created_at', 'updated_at'],
        'donaciones' => [
            'id', 'donante_id', 'registrado_por_id', 'tipo_donacion',
            'recibida_en', 'descripcion', 'observaciones', 'monto', 'moneda',
            'estado', 'decidido_por_id', 'decidida_en', 'observaciones_decision',
            'created_at', 'updated_at',
        ],
        'renglones_donacion' => [
            'id', 'donacion_id', 'tipo', 'descripcion', 'autor', 'cantidad',
            'monto', 'moneda', 'created_at', 'updated_at',
        ],
        'lecturas' => [
            'id', 'lector_id', 'ejemplar_id', 'registrado_por_id',
            'iniciada_en', 'finalizada_en', 'created_at', 'updated_at',
        ],
        'inspecciones' => [
            'id', 'lectura_id', 'inspeccionado_por_id', 'inspeccionada_en', 'resultado',
            'observaciones', 'corrige_inspeccion_id', 'created_at', 'updated_at',
        ],
        'incidencias' => [
            'id', 'lector_id', 'registrado_por_id', 'ocurrida_en',
            'descripcion', 'observaciones', 'lectura_id', 'ejemplar_id', 'estado',
            'created_at', 'updated_at',
        ],
        'reglas_sancion' => [
            'id', 'conducta', 'gravedad', 'tipo_medida', 'dias_duracion',
            'activa', 'created_at', 'updated_at',
        ],
        'regla_sancion_permiso' => ['regla_sancion_id', 'permiso_id'],
        'sanciones' => [
            'id', 'incidencia_id', 'regla_sancion_id', 'decidido_por_id',
            'aplicada_en', 'estado', 'vence_en', 'cerrada_en', 'cerrado_por_id',
            'conducta_instantanea', 'gravedad_instantanea', 'medida_instantanea',
            'dias_duracion_instantanea', 'created_at', 'updated_at',
        ],
        'sancion_permiso' => ['sancion_id', 'permiso_id'],
        'solicitudes_lectura' => [
            'id', 'lector_id', 'libro_id', 'ejemplar_id', 'estado', 'motivo_rechazo',
            'revisado_por_id', 'revisada_en', 'entregada_en', 'lectura_id',
            'created_at', 'updated_at',
        ],
    ];

    /**
     * Extensiones aprobadas (ADR-0001 D1/D2) y columnas de dominio del
     * Frente 5B en `lecturas`.
     *
     * @var array<string, array<int, string>>
     */
    private const APPROVED_EXTENSIONS = [
        'roles' => ['deleted_at'],
        'usuarios' => ['deleted_at'],
        'autores' => ['deleted_at', 'apellido', 'fecha_nacimiento', 'nacionalidad'],
        'categorias_libro' => ['deleted_at'],
        'colecciones_libro' => ['deleted_at', 'tipo', 'editorial', 'anio'],
        'libros' => ['imagen_portada', 'deleted_at'],
        'ejemplares' => ['cota', 'deleted_at'],
        'donantes' => ['deleted_at'],
        'lecturas' => [
            'pausada_en', 'motivo_pausa', 'reserva_vence_en', 'devolucion_solicitada_en',
        ],
    ];

    /**
     * @var array<string, array<int, string>>
     */
    private const VIEWS = [
        'v_inspecciones_validas' => [
            'id', 'lectura_id', 'inspeccionado_por_id', 'inspeccionada_en', 'resultado',
            'observaciones', 'corrige_inspeccion_id', 'created_at', 'updated_at',
        ],
        'v_estado_ejemplar' => ['ejemplar_id', 'condicion_fisica', 'tiene_lectura_activa', 'esta_disponible'],
        'v_restricciones_activas' => ['lector_id', 'sancion_id', 'permiso_id', 'permiso_codigo'],
    ];

    /**
     * Tablas de framework que no forman parte del modelo.
     *
     * @var array<int, string>
     */
    private const FRAMEWORK_TABLES = [
        'migrations', 'password_reset_tokens', 'sessions', 'cache', 'cache_locks',
        'jobs', 'job_batches', 'failed_jobs', 'activity_log',
    ];

    /**
     * @return array<int, string>
     */
    private function columnsOf(string $table): array
    {
        $columns = array_map(
            static fn (array $column): string => $column['name'],
            Schema::getColumns($table)
        );

        sort($columns);

        return $columns;
    }

    /**
     * @param array<int, string> $columns
     * @return array<int, string>
     */
    private function sorted(array $columns): array
    {
        sort($columns);

        return $columns;
    }

    public function test_the_domain_tables_exist(): void
    {
        foreach (array_keys(self::TABLES) as $table) {
            $this->assertTrue(Schema::hasTable($table), "Falta la tabla {$table}.");
        }

        // 21 tablas del glosario F1 + `solicitudes_lectura` (Frente 4) +
        // `renglones_donacion` (Frente 6).
        $this->assertCount(23, self::TABLES);
    }

    public function test_legacy_tables_are_gone(): void
    {
        foreach ([
            'locations', 'book_cases', 'loans', 'reservations', 'transactions',
            'transaction_details', 'legacy_transactions', 'legacy_loans',
            'legacy_reservations', 'legacy_transaction_details', 'legacy_fines', 'fines',
        ] as $table) {
            $this->assertFalse(Schema::hasTable($table), "La tabla legada {$table} sigue existiendo.");
        }
    }

    public function test_no_undeclared_domain_tables_exist(): void
    {
        $actual = array_map(
            static fn (array $table): string => $table['name'],
            Schema::getTables()
        );

        $undeclared = array_values(array_diff(
            $actual,
            array_keys(self::TABLES),
            self::FRAMEWORK_TABLES
        ));

        $undeclared = array_values(array_filter(
            $undeclared,
            static fn (string $name): bool => ! str_starts_with($name, 'sqlite_')
        ));

        $this->assertSame([], $undeclared, 'Hay tablas no declaradas en el glosario.');
    }

    public function test_each_table_has_exactly_the_glossary_columns(): void
    {
        foreach (self::TABLES as $table => $dictionaryColumns) {
            $expected = $this->sorted(array_merge(
                $dictionaryColumns,
                self::APPROVED_EXTENSIONS[$table] ?? []
            ));

            $this->assertSame(
                $expected,
                $this->columnsOf($table),
                "Las columnas de {$table} no coinciden con el glosario."
            );
        }
    }

    public function test_the_primary_keys_match_the_glossary(): void
    {
        foreach (self::TABLES as $table => $columns) {
            $primary = collect(Schema::getIndexes($table))
                ->firstWhere('primary', true);

            $this->assertNotNull($primary, "La tabla {$table} no tiene PK.");

            $expected = match ($table) {
                'rol_permiso' => ['rol_id', 'permiso_id'],
                'autor_libro' => ['libro_id', 'autor_id'],
                'libro_categoria' => ['libro_id', 'categoria_libro_id'],
                'libro_coleccion' => ['libro_id', 'coleccion_libro_id'],
                'regla_sancion_permiso' => ['regla_sancion_id', 'permiso_id'],
                'sancion_permiso' => ['sancion_id', 'permiso_id'],
                default => ['id'],
            };

            $this->assertSame($expected, $primary['columns'], "PK inesperada en {$table}.");
        }
    }

    public function test_main_unique_constraints_exist(): void
    {
        $expected = [
            ['roles', ['nombre']],
            ['permisos', ['codigo']],
            ['usuarios', ['cedula']],
            ['usuarios', ['email']],
            ['categorias_libro', ['nombre']],
            ['colecciones_libro', ['nombre']],
            ['libros', ['isbn']],
            ['ejemplares', ['cota']],
            ['lecturas', ['id', 'ejemplar_id']],
            ['inspecciones', ['id', 'lectura_id']],
            ['inspecciones', ['corrige_inspeccion_id']],
            ['sanciones', ['incidencia_id']],
            ['solicitudes_lectura', ['lectura_id']],
        ];

        foreach ($expected as [$table, $columns]) {
            $found = collect(Schema::getIndexes($table))->contains(
                static fn (array $index): bool => $index['unique'] === true
                    && ! $index['primary']
                    && $index['columns'] === $columns
            );

            $this->assertTrue(
                $found,
                'Falta el UNIQUE ('.implode(', ', $columns).") en {$table}."
            );
        }
    }

    public function test_main_foreign_keys_point_to_the_right_tables(): void
    {
        $expected = [
            ['rol_permiso', 'rol_id', 'roles'],
            ['rol_permiso', 'permiso_id', 'permisos'],
            ['usuarios', 'rol_id', 'roles'],
            ['autor_libro', 'libro_id', 'libros'],
            ['autor_libro', 'autor_id', 'autores'],
            ['libro_categoria', 'libro_id', 'libros'],
            ['libro_categoria', 'categoria_libro_id', 'categorias_libro'],
            ['libro_coleccion', 'libro_id', 'libros'],
            ['libro_coleccion', 'coleccion_libro_id', 'colecciones_libro'],
            ['ejemplares', 'libro_id', 'libros'],
            ['ejemplares', 'donacion_id', 'donaciones'],
            ['donaciones', 'donante_id', 'donantes'],
            ['donaciones', 'registrado_por_id', 'usuarios'],
            ['renglones_donacion', 'donacion_id', 'donaciones'],
            ['lecturas', 'lector_id', 'usuarios'],
            ['lecturas', 'ejemplar_id', 'ejemplares'],
            ['inspecciones', 'lectura_id', 'lecturas'],
            ['incidencias', 'lector_id', 'usuarios'],
            ['sanciones', 'incidencia_id', 'incidencias'],
            ['sanciones', 'regla_sancion_id', 'reglas_sancion'],
            ['sancion_permiso', 'sancion_id', 'sanciones'],
            ['solicitudes_lectura', 'lector_id', 'usuarios'],
            ['solicitudes_lectura', 'libro_id', 'libros'],
            ['solicitudes_lectura', 'ejemplar_id', 'ejemplares'],
            ['solicitudes_lectura', 'revisado_por_id', 'usuarios'],
            ['solicitudes_lectura', 'lectura_id', 'lecturas'],
        ];

        foreach ($expected as [$table, $column, $parent]) {
            $found = collect(Schema::getForeignKeys($table))->contains(
                static fn (array $foreign): bool => in_array($column, $foreign['columns'], true)
                    && $foreign['foreign_table'] === $parent
            );

            $this->assertTrue($found, "Falta la FK {$table}.{$column} → {$parent}.");
        }
    }

    public function test_foreign_key_delete_actions_match_the_glossary(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('SQLite no permite alterar FK; las acciones se verifican en PostgreSQL.');
        }

        $expected = [
            ['ejemplares', 'libro_id', 'restrict'],
            ['usuarios', 'rol_id', 'restrict'],
            ['donaciones', 'donante_id', 'restrict'],
            ['ejemplares', 'donacion_id', 'set null'],
            ['renglones_donacion', 'donacion_id', 'cascade'],
            ['lecturas', 'ejemplar_id', 'restrict'],
            ['inspecciones', 'lectura_id', 'restrict'],
            ['sanciones', 'incidencia_id', 'restrict'],
            ['rol_permiso', 'rol_id', 'cascade'],
            ['autor_libro', 'libro_id', 'cascade'],
        ];

        foreach ($expected as [$table, $column, $action]) {
            $foreign = collect(Schema::getForeignKeys($table))
                ->first(fn (array $key): bool => in_array($column, $key['columns'], true));

            $this->assertNotNull($foreign, "No se encontró la FK {$table}.{$column}.");
            $this->assertSame($action, $foreign['on_delete'], "Acción inesperada en {$table}.{$column}.");
        }
    }

    public function test_the_three_glossary_views_exist_with_their_columns(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('Las vistas del glosario son PostgreSQL; en SQLite se usan scopes Eloquent.');
        }

        $views = array_map(
            static fn (array $view): string => $view['name'],
            Schema::getViews()
        );

        $this->assertCount(3, self::VIEWS);

        foreach (self::VIEWS as $view => $columns) {
            $this->assertContains($view, $views, "Falta la vista {$view}.");
            $this->assertSame(
                $this->sorted($columns),
                $this->columnsOf($view),
                "Las columnas de {$view} no coinciden."
            );
        }
    }
}
