<?php

declare(strict_types=1);

namespace Tests\Feature\Schema;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * F7-T6 · Auditoría automática esquema ↔ diccionario de datos.
 *
 * Fuente canónica: `docs/rewrite/normativa/diccionario-de-datos.md`.
 * Las únicas diferencias permitidas son las extensiones aprobadas en el
 * ADR-0001:
 *   D1 · `deleted_at` en entidades de negocio.
 *   D2 · `books.imagen_portada` y `book_copies.barcode`.
 *
 * El test falla si falta una tabla/columna/vista declarada **o** si aparece
 * una columna no declarada fuera de la lista blanca.
 */
class SchemaAlignmentTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Columnas del diccionario, sin extensiones aprobadas.
     *
     * @var array<string, array<int, string>>
     */
    private const TABLES = [
        'roles' => ['id', 'name', 'description', 'created_at', 'updated_at'],
        'permissions' => ['id', 'name', 'description', 'created_at', 'updated_at'],
        'role_permissions' => ['role_id', 'permission_id'],
        'users' => [
            'id', 'first_name', 'middle_name', 'first_surname', 'second_surname',
            'identification_number', 'email', 'email_verified_at', 'password',
            'remember_token', 'status', 'role_id', 'created_at', 'updated_at',
        ],
        'authors' => ['id', 'name', 'created_at', 'updated_at'],
        'book_categories' => ['id', 'name', 'description', 'created_at', 'updated_at'],
        'book_collections' => ['id', 'name', 'description', 'created_at', 'updated_at'],
        'books' => [
            'id', 'title', 'edition', 'publication_city', 'publisher',
            'publication_year', 'page_count', 'volume', 'isbn', 'observations',
            'dewey_cutter', 'created_at', 'updated_at',
        ],
        'author_book' => ['book_id', 'author_id'],
        'book_category_book' => ['book_id', 'book_category_id'],
        'book_book_collection' => ['book_id', 'book_collection_id'],
        'book_copies' => [
            'id', 'book_id', 'is_restricted', 'operational_status',
            'donation_id', 'created_at', 'updated_at',
        ],
        'donors' => ['id', 'donor_type', 'name', 'phone', 'email', 'created_at', 'updated_at'],
        'donations' => [
            'id', 'donor_id', 'registered_by_user_id', 'donation_type',
            'received_at', 'description', 'observations', 'amount', 'currency',
            'status', 'decided_by_user_id', 'decided_at', 'decision_observations',
            'created_at', 'updated_at',
        ],
        'readings' => [
            'id', 'reader_user_id', 'book_copy_id', 'registered_by_user_id',
            'started_at', 'finalized_at', 'created_at', 'updated_at',
        ],
        'inspections' => [
            'id', 'reading_id', 'inspected_by_user_id', 'inspected_at', 'result',
            'observations', 'corrects_inspection_id', 'created_at', 'updated_at',
        ],
        'incidents' => [
            'id', 'reader_user_id', 'registered_by_user_id', 'occurred_at',
            'description', 'observations', 'reading_id', 'book_copy_id', 'status',
            'created_at', 'updated_at',
        ],
        'sanction_rules' => [
            'id', 'conduct', 'severity', 'measure_type', 'duration_days',
            'is_active', 'created_at', 'updated_at',
        ],
        'sanction_rule_permissions' => ['sanction_rule_id', 'permission_id'],
        'sanctions' => [
            'id', 'incident_id', 'sanction_rule_id', 'decided_by_user_id',
            'applied_at', 'status', 'expires_at', 'closed_at', 'closed_by_user_id',
            'conduct_snapshot', 'severity_snapshot', 'measure_snapshot',
            'duration_days_snapshot', 'created_at', 'updated_at',
        ],
        'sanction_permissions' => ['sanction_id', 'permission_id'],
    ];

    /**
     * Extensiones aprobadas (ADR-0001 D1/D2).
     *
     * @var array<string, array<int, string>>
     */
    private const APPROVED_EXTENSIONS = [
        'roles' => ['deleted_at'],
        'users' => ['deleted_at'],
        'authors' => ['deleted_at'],
        'book_categories' => ['deleted_at'],
        'book_collections' => ['deleted_at'],
        'books' => ['imagen_portada', 'deleted_at'],
        'book_copies' => ['barcode', 'deleted_at'],
        'donors' => ['deleted_at'],
    ];

    /**
     * @var array<string, array<int, string>>
     */
    private const VIEWS = [
        'v_valid_inspections' => [
            'id', 'reading_id', 'inspected_by_user_id', 'inspected_at', 'result',
            'observations', 'corrects_inspection_id', 'created_at', 'updated_at',
        ],
        'v_book_copy_status' => ['book_copy_id', 'physical_condition', 'has_active_reading', 'is_available'],
        'v_active_restrictions' => ['reader_user_id', 'sanction_id', 'permission_id', 'permission_name'],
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

    public function test_the_21_domain_tables_exist(): void
    {
        foreach (array_keys(self::TABLES) as $table) {
            $this->assertTrue(Schema::hasTable($table), "Falta la tabla {$table}.");
        }

        $this->assertCount(21, self::TABLES);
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

        $this->assertSame([], $undeclared, 'Hay tablas no declaradas en el diccionario.');
    }

    public function test_each_table_has_exactly_the_dictionary_columns(): void
    {
        foreach (self::TABLES as $table => $dictionaryColumns) {
            $expected = $this->sorted(array_merge(
                $dictionaryColumns,
                self::APPROVED_EXTENSIONS[$table] ?? []
            ));

            $this->assertSame(
                $expected,
                $this->columnsOf($table),
                "Las columnas de {$table} no coinciden con el diccionario."
            );
        }
    }

    public function test_the_primary_keys_match_the_dictionary(): void
    {
        foreach (self::TABLES as $table => $columns) {
            $primary = collect(Schema::getIndexes($table))
                ->firstWhere('primary', true);

            $this->assertNotNull($primary, "La tabla {$table} no tiene PK.");

            $expected = match ($table) {
                'role_permissions' => ['role_id', 'permission_id'],
                'author_book' => ['book_id', 'author_id'],
                'book_category_book' => ['book_id', 'book_category_id'],
                'book_book_collection' => ['book_id', 'book_collection_id'],
                'sanction_rule_permissions' => ['sanction_rule_id', 'permission_id'],
                'sanction_permissions' => ['sanction_id', 'permission_id'],
                default => ['id'],
            };

            $this->assertSame($expected, $primary['columns'], "PK inesperada en {$table}.");
        }
    }

    public function test_main_unique_constraints_exist(): void
    {
        $expected = [
            ['roles', ['name']],
            ['permissions', ['name']],
            ['users', ['identification_number']],
            ['users', ['email']],
            ['book_categories', ['name']],
            ['book_collections', ['name']],
            ['books', ['isbn']],
            ['book_copies', ['barcode']],
            ['readings', ['id', 'book_copy_id']],
            ['inspections', ['id', 'reading_id']],
            ['inspections', ['corrects_inspection_id']],
            ['sanctions', ['incident_id']],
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
            ['role_permissions', 'role_id', 'roles'],
            ['role_permissions', 'permission_id', 'permissions'],
            ['users', 'role_id', 'roles'],
            ['author_book', 'book_id', 'books'],
            ['author_book', 'author_id', 'authors'],
            ['book_category_book', 'book_id', 'books'],
            ['book_category_book', 'book_category_id', 'book_categories'],
            ['book_book_collection', 'book_id', 'books'],
            ['book_book_collection', 'book_collection_id', 'book_collections'],
            ['book_copies', 'book_id', 'books'],
            ['book_copies', 'donation_id', 'donations'],
            ['donations', 'donor_id', 'donors'],
            ['donations', 'registered_by_user_id', 'users'],
            ['readings', 'reader_user_id', 'users'],
            ['readings', 'book_copy_id', 'book_copies'],
            ['inspections', 'reading_id', 'readings'],
            ['incidents', 'reader_user_id', 'users'],
            ['sanctions', 'incident_id', 'incidents'],
            ['sanctions', 'sanction_rule_id', 'sanction_rules'],
            ['sanction_permissions', 'sanction_id', 'sanctions'],
        ];

        foreach ($expected as [$table, $column, $parent]) {
            $found = collect(Schema::getForeignKeys($table))->contains(
                static fn (array $foreign): bool => in_array($column, $foreign['columns'], true)
                    && $foreign['foreign_table'] === $parent
            );

            $this->assertTrue($found, "Falta la FK {$table}.{$column} → {$parent}.");
        }
    }

    public function test_foreign_key_delete_actions_match_the_dictionary(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('SQLite no permite alterar FK; las acciones se verifican en PostgreSQL.');
        }

        $expected = [
            ['book_copies', 'book_id', 'restrict'],
            ['users', 'role_id', 'restrict'],
            ['donations', 'donor_id', 'restrict'],
            ['book_copies', 'donation_id', 'set null'],
            ['readings', 'book_copy_id', 'restrict'],
            ['inspections', 'reading_id', 'restrict'],
            ['sanctions', 'incident_id', 'restrict'],
            ['role_permissions', 'role_id', 'cascade'],
            ['author_book', 'book_id', 'cascade'],
        ];

        foreach ($expected as [$table, $column, $action]) {
            $foreign = collect(Schema::getForeignKeys($table))
                ->first(fn (array $key): bool => in_array($column, $key['columns'], true));

            $this->assertNotNull($foreign, "No se encontró la FK {$table}.{$column}.");
            $this->assertSame($action, $foreign['on_delete'], "Acción inesperada en {$table}.{$column}.");
        }
    }

    public function test_the_three_dictionary_views_exist_with_their_columns(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('Las vistas del diccionario son PostgreSQL; en SQLite se usan scopes Eloquent.');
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
