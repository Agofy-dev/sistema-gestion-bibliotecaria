<?php

declare(strict_types=1);

use App\Models\Author;
use App\Models\Book;
use App\Models\BookCategory;
use App\Models\BookCopy;
use App\Models\Donation;
use App\Models\Donor;
use App\Models\Inspection;
use App\Models\Reading;
use App\Models\Role;
use App\Models\User;
use App\Services\Reports\FormateadorExcel;
use App\Services\Reports\FormateadorPdf;
use App\Services\Reports\GeneradorReportes;
use Illuminate\Support\Carbon;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Writer\Html;

require __DIR__.'/../vendor/autoload.php';

$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$out = __DIR__.'/exportados';
if (! is_dir($out)) {
    mkdir($out, 0755, true);
}

$director = User::query()->where('email', 'director.demo@example.com')->firstOrFail();
$lectorRole = Role::byKey('lector');

$reader = User::updateOrCreate(
    ['email' => 'lectora.demo@example.com'],
    [
        'first_name' => 'Lectora',
        'middle_name' => 'Carmen',
        'first_surname' => 'Pérez',
        'second_surname' => 'Suárez',
        'identification_number' => 'V-89000123',
        'password' => 'Demo-Lector-2026!',
        'role_id' => $lectorRole?->id,
    ]
);

$author = Author::firstOrCreate(['name' => 'Autora Demo']);
$category = BookCategory::firstOrCreate(
    ['name' => 'Novela contemporánea'],
    ['description' => 'Narrativa contemporánea de la colección institucional.']
);

$book = Book::firstOrCreate(
    ['isbn' => '9780000000001'],
    [
        'title' => 'La casa de los sueños',
        'edition' => 'Primera edición',
        'publication_city' => 'Cumaná',
        'publisher' => 'Ediciones Demo',
        'publication_year' => 2026,
        'page_count' => 184,
        'dewey_cutter' => '863.6 D37',
        'observations' => 'Obra de demostración para el recorrido del sistema.',
    ]
);
$book->authors()->syncWithoutDetaching([$author->id]);
$book->categories()->syncWithoutDetaching([$category->id]);

$copy = BookCopy::firstOrCreate(
    ['barcode' => 'DEMO-0001'],
    ['book_id' => $book->id, 'operational_status' => BookCopy::STATUS_ACTIVO]
);

$donor = Donor::firstOrCreate(
    ['email' => 'donante.demo@example.com'],
    [
        'donor_type' => Donor::TYPE_PERSONA_JURIDICA,
        'name' => 'Fundación Cultural Demo',
    ]
);

$donation = Donation::firstOrCreate(
    ['description' => 'Lote de obras para la sala de lectura.'],
    [
        'donor_id' => $donor->id,
        'registered_by_user_id' => $director->id,
        'donation_type' => Donation::TYPE_BIBLIOGRAFICA,
        'received_at' => Carbon::now()->subDays(3),
        'status' => Donation::STATUS_ACEPTADA,
        'decided_by_user_id' => $director->id,
        'decided_at' => Carbon::now()->subDays(2),
    ]
);

$donatedCopy = BookCopy::firstOrCreate(
    ['barcode' => 'DEMO-0002'],
    [
        'book_id' => $book->id,
        'operational_status' => BookCopy::STATUS_ACTIVO,
        'donation_id' => $donation->id,
    ]
);

$reading = Reading::firstOrCreate(
    [
        'reader_user_id' => $reader->id,
        'book_copy_id' => $copy->id,
        'started_at' => Carbon::now()->subDay(),
    ],
    [
        'registered_by_user_id' => $director->id,
        'finalized_at' => Carbon::now()->subHours(2),
    ]
);

Inspection::firstOrCreate(
    ['reading_id' => $reading->id],
    [
        'inspected_by_user_id' => $director->id,
        'inspected_at' => Carbon::now()->subHours(2),
        'result' => Inspection::RESULT_BUENAS_CONDICIONES,
        'observations' => 'Inspección de demostración: sin daños.',
    ]
);

$generator = app(GeneradorReportes::class);

$pdf = $generator->generar(GeneradorReportes::TIPO_READINGS, [], new FormateadorPdf);
copy($pdf, $out.'/reporte-lecturas.pdf');
@unlink($pdf);

$donationsXlsx = $generator->generar(GeneradorReportes::TIPO_DONATIONS, [], new FormateadorExcel);
copy($donationsXlsx, $out.'/reporte-donaciones.xlsx');
@unlink($donationsXlsx);

$historyXlsx = $generator->generar(GeneradorReportes::TIPO_HISTORY, [], new FormateadorExcel);
copy($historyXlsx, $out.'/historial-actividad.xlsx');
@unlink($historyXlsx);

foreach ([
    'reporte-donaciones.xlsx' => 'preview-donaciones.html',
    'historial-actividad.xlsx' => 'preview-historial.html',
] as $source => $target) {
    $spreadsheet = IOFactory::load($out.'/'.$source);
    (new Html($spreadsheet))->save($out.'/'.$target);

    $preview = file_get_contents($out.'/'.$target);
    $style = <<<'CSS'
<style>
html, body { background: #ffffff; }
body { font-family: Figtree, -apple-system, "Segoe UI", sans-serif !important; padding: 24px 28px !important; color: #0A0A0A; }
table { width: 100% !important; border-collapse: collapse !important; }
td, th { padding: 9px 11px !important; font-family: Figtree, -apple-system, "Segoe UI", sans-serif !important; }
th { background: #295458 !important; color: #fff !important; font-weight: 600 !important; }
</style>
CSS;
    $preview = str_replace('</head>', $style."\n</head>", (string) $preview);
    $preview = (string) preg_replace(
        '/<tr[^>]*>\s*(?:<td[^>]*>&nbsp;<\/td>\s*)+<\/tr>/u',
        '',
        $preview
    );
    file_put_contents($out.'/'.$target, $preview);
}

echo 'Exportables generados en '.$out.PHP_EOL;
foreach (glob($out.'/*') as $file) {
    echo ' - '.basename($file).' ('.number_format(filesize($file) / 1024, 1).' KB)'.PHP_EOL;
}
