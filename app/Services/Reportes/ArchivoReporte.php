<?php

declare(strict_types=1);

namespace App\Services\Reportes;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * Nombres y ubicación de los archivos de reporte.
 *
 * Los reportes se escriben en `storage/app/reportes/` (nunca en `public/`) con
 * un nombre único para que dos exportaciones simultáneas no se pisen. La capa
 * web descarga el archivo y lo elimina después de enviarlo.
 */
final class ArchivoReporte
{
    public static function ruta(string $tipo, string $extension): string
    {
        $directorio = storage_path('app/reportes');

        File::ensureDirectoryExists($directorio, 0755, true);

        $nombre = sprintf(
            '%s-%s-%s.%s',
            Str::slug($tipo),
            now()->format('Ymd-His'),
            (string) Str::uuid(),
            ltrim($extension, '.')
        );

        return $directorio.DIRECTORY_SEPARATOR.$nombre;
    }
}
