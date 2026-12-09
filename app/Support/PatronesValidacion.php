<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Patrones compartidos para los datos personales y de contacto del usuario.
 *
 * El servidor valida con la regla `regex` y los formularios Blade replican el
 * mismo formato con el atributo HTML `pattern`. Al vivir en un solo lugar se
 * evita que cliente y servidor acepten conjuntos de valores distintos.
 *
 * Formatos acordados con los datos existentes del sistema:
 * - Nombre: letras (acentos y ñ incluidas), espacios, guion y apóstrofo.
 * - Cédula: prefijo V/E opcional, guion opcional y entre 6 y 9 dígitos.
 *   Cubre `V-12345678`, `12345678` y la cédula del seeder `00000000`.
 * - Teléfono: móvil venezolano `04xx` con separador opcional y 7 dígitos.
 *   Cubre `0414-1234567`, `0414 1234567` y `04141234567`.
 */
final class PatronesValidacion
{
    /** Nombre o apellido: palabras de letras separadas por espacio, guion o apóstrofo. */
    public const NOMBRE = "/^[\p{L}]+(?:[\s'\-]+[\p{L}]+)*$/u";

    /** Cédula venezolana con prefijo y guion opcionales. */
    public const CEDULA = '/^(?:[VE]-?)?\d{6,9}$/';

    /** Teléfono móvil venezolano: 04xx y 7 dígitos con separadores opcionales. */
    public const TELEFONO = '/^04\d{2}[-\s]?\d{3}[-\s]?\d{4}$/';

    /** Equivalente HTML de NOMBRE para el atributo `pattern`. */
    public const NOMBRE_HTML = "[A-Za-zÁÉÍÓÚÜÑáéíóúüñ' \\-]+";

    /** Equivalente HTML de CEDULA para el atributo `pattern`. */
    public const CEDULA_HTML = '(?:[VEve]-?)?[0-9]{6,9}';

    /** Equivalente HTML de TELEFONO para el atributo `pattern`. */
    public const TELEFONO_HTML = '04[0-9]{2}[ \\-]?[0-9]{3}[ \\-]?[0-9]{4}';

    /**
     * Normaliza los campos personales y de contacto presentes en la entrada.
     *
     * @param  array<string, mixed>  $datos
     * @return array<string, mixed>
     */
    public static function normalizar(array $datos): array
    {
        foreach (['primer_nombre', 'segundo_nombre', 'primer_apellido', 'segundo_apellido'] as $campo) {
            if (array_key_exists($campo, $datos)) {
                $datos[$campo] = self::texto($datos[$campo]);
            }
        }

        if (array_key_exists('cedula', $datos) && is_string($datos['cedula'])) {
            $datos['cedula'] = strtoupper(trim($datos['cedula']));
        }

        if (array_key_exists('telefono', $datos)) {
            $telefono = self::texto($datos['telefono']);
            $datos['telefono'] = $telefono === '' ? null : $telefono;
        }

        if (array_key_exists('email', $datos) && is_string($datos['email'])) {
            $datos['email'] = strtolower(trim($datos['email']));
        }

        return $datos;
    }

    /**
     * Recorta y colapsa los espacios internos de un texto.
     */
    private static function texto(mixed $valor): mixed
    {
        if (! is_string($valor)) {
            return $valor;
        }

        return preg_replace('/\s+/u', ' ', trim($valor));
    }
}
