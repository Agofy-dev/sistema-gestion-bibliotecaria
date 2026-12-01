<?php

declare(strict_types=1);

/**
 * Guard de idioma del dominio (ADR-0004).
 *
 * Falla si encuentra identificadores de dominio en inglés en el código de
 * aplicación, rutas, vistas, migraciones, seeders, factories o tests.
 *
 * Uso:
 *   php scripts/verificar-idioma.php
 *   php scripts/verificar-idioma.php --summary
 *   php scripts/verificar-idioma.php --json
 *   php scripts/verificar-idioma.php --limit=50
 *
 * Salida: 0 si no hay hallazgos; 1 si hay.
 *
 * Este guard es deliberadamente conservador: no intenta demostrar que todo el
 * código está en español, solo impide que vuelvan los términos de dominio que
 * el refactor F1–F9 está retirando. La lista se amplía en F9.
 */

$root = dirname(__DIR__);

$options = getopt('', ['summary', 'json', 'limit::', 'paths::']);
$summary = isset($options['summary']);
$json = isset($options['json']);
$limit = isset($options['limit']) ? max(1, (int) $options['limit']) : 200;

$paths = isset($options['paths'])
    ? array_filter(array_map('trim', explode(',', (string) $options['paths'])))
    : ['app', 'routes', 'resources/views', 'database/seeders', 'database/factories', 'database/migrations', 'tests', 'e2e'];

/**
 * Directorios y archivos que son framework, Breeze o vendor publicado.
 */
$excludedPrefixes = [
    'app/Http/Controllers/Auth/',
    'app/Http/Requests/Auth/',
    'app/View/Components/AppLayout.php',
    'app/View/Components/GuestLayout.php',
    'resources/views/auth/',
    'resources/views/vendor/',
    'e2e/node_modules/',
    'e2e/playwright-report/',
    'e2e/test-results/',
    'database/migrations/0001_01_01_000000_create_users_table.php',
    'database/migrations/0001_01_01_000001_create_cache_table.php',
    'database/migrations/0001_01_01_000002_create_jobs_table.php',
    'tests/Feature/Auth/',
];

$excludedComponents = [
    'application-logo',
    'auth-session-status',
    'danger-button',
    'dropdown',
    'dropdown-link',
    'input-error',
    'input-label',
    'modal',
    'nav-link',
    'primary-button',
    'responsive-nav-link',
    'secondary-button',
    'text-input',
];

/**
 * Términos de dominio que deben desaparecer. Se agrupan para poder reportar
 * el término encontrado.
 *
 * @var array<string, string>
 */
$patterns = [
    // Tablas y pivotes.
    'tabla users' => '\busers\b',
    'tabla permissions' => '\bpermissions\b',
    'tabla role_permissions' => '\brole_permissions\b',
    'tabla authors' => '\bauthors\b',
    'tabla author_book' => '\bauthor_book\b',
    'tabla book_categories' => '\bbook_categories\b',
    'tabla book_category_book' => '\bbook_category_book\b',
    'tabla book_collections' => '\bbook_collections\b',
    'tabla book_book_collection' => '\bbook_book_collection\b',
    'tabla books' => '\bbooks\b',
    'tabla book_copies' => '\bbook_copies\b',
    'tabla donors' => '\bdonors\b',
    'tabla donations' => '\bdonations\b',
    'tabla readings' => '\breadings\b',
    'tabla inspections' => '\binspections\b',
    'tabla incidents' => '\bincidents\b',
    'tabla sanction_rules' => '\bsanction_rules\b',
    'tabla sanction_rule_permissions' => '\bsanction_rule_permissions\b',
    'tabla sanctions' => '\bsanctions\b',
    'tabla sanction_permissions' => '\bsanction_permissions\b',

    // Modelos y clases.
    'clase User' => '\bUser\b',
    'clase Role' => '\bRole\b',
    'clase Permission' => '\bPermission\b',
    'clase Author' => '\bAuthor\b',
    'clase Book' => '\bBook\b',
    'clase BookCategory' => '\bBookCategory\b',
    'clase BookCollection' => '\bBookCollection\b',
    'clase BookCopy' => '\bBookCopy\b',
    'clase Donor' => '\bDonor\b',
    'clase Donation' => '\bDonation\b',
    'clase Reading' => '\bReading\b',
    'clase Inspection' => '\bInspection\b',
    'clase Incident' => '\bIncident\b',
    'clase SanctionRule' => '\bSanctionRule\b',
    'clase Sanction' => '\bSanction\b',

    // Servicios y middleware.
    'servicio BookService' => '\bBookService\b',
    'servicio UserService' => '\bUserService\b',
    'servicio ReadingService' => '\bReadingService\b',
    'servicio InspectionService' => '\bInspectionService\b',
    'servicio SanctionService' => '\bSanctionService\b',
    'servicio DonationService' => '\bDonationService\b',
    'servicio HistoryService' => '\bHistoryService\b',
    'servicio ReaderStatusService' => '\bReaderStatusService\b',
    'middleware CheckPermission' => '\bCheckPermission\b',
    'middleware AdminMiddleware' => '\bAdminMiddleware\b',
    'middleware SuperAdminMiddleware' => '\bSuperAdminMiddleware\b',
    'middleware SecurityHeaders' => '\bSecurityHeaders\b',
    'excepción BusinessRuleException' => '\bBusinessRuleException\b',
    'comando SanctionsExpire' => '\bSanctionsExpire\b',

    // Métodos de autorización.
    'método hasPermission' => '\bhasPermission\b',
    'método hasRole' => '\bhasRole\b',
    'método effectivePermissions' => '\beffectivePermissions\b',

    // Columnas de dominio.
    'columna first_name' => '\bfirst_name\b',
    'columna middle_name' => '\bmiddle_name\b',
    'columna first_surname' => '\bfirst_surname\b',
    'columna second_surname' => '\bsecond_surname\b',
    'columna identification_number' => '\bidentification_number\b',
    'columna role_id' => '\brole_id\b',
    'columna book_id' => '\bbook_id\b',
    'columna book_copy_id' => '\bbook_copy_id\b',
    'columna reader_user_id' => '\breader_user_id\b',
    'columna registered_by_user_id' => '\bregistered_by_user_id\b',
    'columna inspected_by_user_id' => '\binspected_by_user_id\b',
    'columna decided_by_user_id' => '\bdecided_by_user_id\b',
    'columna closed_by_user_id' => '\bclosed_by_user_id\b',
    'columna sanction_rule_id' => '\bsanction_rule_id\b',
    'columna incident_id' => '\bincident_id\b',
    'columna donation_id' => '\bdonation_id\b',
    'columna donor_id' => '\bdonor_id\b',
    'columna started_at' => '\bstarted_at\b',
    'columna finalized_at' => '\bfinalized_at\b',
    'columna inspected_at' => '\binspected_at\b',
    'columna occurred_at' => '\boccurred_at\b',
    'columna received_at' => '\breceived_at\b',
    'columna decided_at' => '\bdecided_at\b',
    'columna closed_at' => '\bclosed_at\b',
    'columna expires_at' => '\bexpires_at\b',
    'columna operational_status' => '\boperational_status\b',
    'columna is_restricted' => '\bis_restricted\b',
    'columna barcode' => '\bbarcode\b',
    'columna page_count' => '\bpage_count\b',
    'columna publication_city' => '\bpublication_city\b',
    'columna publication_year' => '\bpublication_year\b',
    'columna publisher' => '\bpublisher\b',
    'columna edition' => '\bedition\b',
    'columna volume' => '\bvolume\b',
    'columna dewey_cutter' => '\bdewey_cutter\b',
    'columna donor_type' => '\bdonor_type\b',
    'columna donation_type' => '\bdonation_type\b',
    'columna measure_type' => '\bmeasure_type\b',
    'columna duration_days' => '\bduration_days\b',
    'columna conduct_snapshot' => '\bconduct_snapshot\b',
    'columna severity_snapshot' => '\bseverity_snapshot\b',
    'columna measure_snapshot' => '\bmeasure_snapshot\b',
    'columna duration_days_snapshot' => '\bduration_days_snapshot\b',

    // Rutas y nombres de ruta.
    'ruta authors' => "['\"/]authors(?:[.'\"/]|\\b)",
    'ruta books' => "['\"/]books(?:[.'\"/]|\\b)",
    'ruta book-categories' => '\bbook-categories\b',
    'ruta book-collections' => '\bbook-collections\b',
    'ruta book-copies' => '\bbook-copies\b',
    'ruta donations' => '\bdonations\b',
    'ruta donors' => '\bdonors\b',
    'ruta readings' => '\breadings\b',
    'ruta inspections' => '\binspections\b',
    'ruta incidents' => '\bincidents\b',
    'ruta sanction-rules' => '\bsanction-rules\b',
    'ruta sanctions' => '\bsanctions\b',
    'ruta reports' => '\breports\b',
    'ruta history' => '\bhistory\b',
    'ruta catalog' => '\bcatalog\b',
    'ruta my-status' => '\bmy-status\b',
    'ruta dashboard' => '\bdashboard\b',
    'ruta profile' => '\bprofile\b',
];

/**
 * Términos que son ruido en contextos de framework. Se eliminan de la línea
 * antes de aplicar los patrones.
 */
$noise = [
    'Illuminate\\Foundation\\Auth\\User',
    'assertStatus',
    'statusCode',
    'withStatus',
    'getStatusCode',
    'assertRedirect',
    'assertSee',
    'assertDatabaseHas',
    'assertDatabaseMissing',
    'assertJson',
    'assertSessionHas',
    'assertAuthenticated',
    'assertGuest',
    'assertForbidden',
    'assertNotFound',
    'assertOk',
    'assertCreated',
    'assertNoContent',
    'assertUnauthorized',
    'assertValidationErrors',
    'assertInvalid',
    'assertValid',
    'assertTrue',
    'assertFalse',
    'assertNull',
    'assertNotNull',
    'assertSame',
    'assertEquals',
    'assertCount',
    'assertEmpty',
    'assertNotEmpty',
    'assertInstanceOf',
    'assertStringContainsString',
];

$findings = [];
$filesScanned = 0;
$filesSkipped = 0;

foreach ($paths as $relativePath) {
    $absolutePath = $root.DIRECTORY_SEPARATOR.$relativePath;

    if (! file_exists($absolutePath)) {
        continue;
    }

    if (is_file($absolutePath)) {
        $files = [new SplFileInfo($absolutePath)];
    } else {
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($absolutePath, FilesystemIterator::SKIP_DOTS)
        );
        $files = [];
        foreach ($iterator as $file) {
            if ($file->isFile() && in_array($file->getExtension(), ['php', 'ts', 'js'], true)) {
                $files[] = $file;
            }
        }
    }

    foreach ($files as $file) {
        $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1));

        if (preg_match('#/vendor/pagination/.*\.blade\.php$#', $relative)) {
            $filesSkipped++;
            continue;
        }

        if (preg_match('#resources/views/components/([a-z0-9-]+)\.blade\.php$#', $relative, $m)
            && in_array($m[1], $excludedComponents, true)) {
            $filesSkipped++;
            continue;
        }

        $excluded = false;
        foreach ($excludedPrefixes as $prefix) {
            if (str_starts_with($relative, $prefix)) {
                $excluded = true;
                break;
            }
        }
        if ($excluded) {
            $filesSkipped++;
            continue;
        }

        $contents = @file_get_contents($file->getPathname());
        if ($contents === false) {
            continue;
        }

        $filesScanned++;
        $lines = preg_split('/\R/', $contents) ?: [];

        foreach ($lines as $number => $line) {
            // Ignorar líneas de puro comentario de framework o docblocks vacíos.
            $scanLine = $line;
            foreach ($noise as $term) {
                $scanLine = str_replace($term, '', $scanLine);
            }

            foreach ($patterns as $label => $pattern) {
                if (preg_match('#'.$pattern.'#', $scanLine, $match)) {
                    $findings[] = [
                        'file' => $relative,
                        'line' => $number + 1,
                        'term' => $label,
                        'match' => $match[0],
                        'text' => trim($line),
                    ];
                }
            }
        }
    }
}

usort($findings, static fn (array $a, array $b): int => [$a['file'], $a['line']] <=> [$b['file'], $b['line']]);

$byTerm = [];
foreach ($findings as $finding) {
    $byTerm[$finding['term']] = ($byTerm[$finding['term']] ?? 0) + 1;
}
arsort($byTerm);

if ($json) {
    echo json_encode([
        'ok' => $findings === [],
        'files_scanned' => $filesScanned,
        'files_skipped' => $filesSkipped,
        'findings' => count($findings),
        'by_term' => $byTerm,
        'items' => array_slice($findings, 0, $limit),
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE).PHP_EOL;

    exit($findings === [] ? 0 : 1);
}

if ($summary) {
    echo "Guard de idioma — resumen\n";
    echo "Archivos escaneados: {$filesScanned}\n";
    echo "Archivos omitidos (framework/Breeze/vendor): {$filesSkipped}\n";
    echo 'Hallazgos: '.count($findings)."\n\n";

    if ($byTerm !== []) {
        echo "Por término:\n";
        foreach ($byTerm as $term => $count) {
            echo "  - {$term}: {$count}\n";
        }
        echo "\n";
    }

    echo $findings === []
        ? "OK: no se encontraron identificadores de dominio en inglés.\n"
        : "FALLA: aún hay identificadores de dominio en inglés. Ver detalle con `php scripts/verificar-idioma.php`.\n";

    exit($findings === [] ? 0 : 1);
}

if ($findings === []) {
    echo "OK: no se encontraron identificadores de dominio en inglés.\n";
    exit(0);
}

echo 'Guard de idioma — '.count($findings)." hallazgos\n\n";

$shown = 0;
foreach ($findings as $finding) {
    if ($shown >= $limit) {
        echo '... y '.(count($findings) - $limit)." hallazgos más (usa --limit para ver más).\n";
        break;
    }

    echo "{$finding['file']}:{$finding['line']} [{$finding['term']}] {$finding['match']}\n";
    $shown++;
}

exit(1);
