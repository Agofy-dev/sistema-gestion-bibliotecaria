<?php

declare(strict_types=1);

namespace App\Services\Reportes;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * Nombres y ubicación de los archivos de reporte.
 *
 * Los reportes se escriben en `storage/app/reports/` (nunca en `public/`) con
 * un nombre único para que dos exportaciones simultáneas no se pisen. La capa
 * web descarga el archivo y lo elimina después de enviarlo.
 */
final class ArchivoReporte
{
    public static function path(string $tipo, string $extension): string
    {
        $directory = storage_path('app/reports');

        File::ensureDirectoryExists($directory, 0755, true);

        $name = sprintf(
            '%s-%s-%s.%s',
            Str::slug($tipo),
            now()->format('Ymd-His'),
            (string) Str::uuid(),
            ltrim($extension, '.')
        );

        return $directory.DIRECTORY_SEPARATOR.$name;
    }
}
