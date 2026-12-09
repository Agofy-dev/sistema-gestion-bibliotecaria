<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Donacion;
use App\Models\Donante;
use App\Models\RenglonDonacion;
use App\Models\Usuario;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Registro y decisión de donaciones (Frente 6).
 *
 * Una donación agrupa uno o varios renglones (bibliográficos, artículos o
 * monetarios). La validación completa se repite aquí dentro de la
 * transacción, además de `GuardarDonacionRequest`, porque el servicio es la
 * última defensa del dominio. El encabezado de `donaciones` toma el tipo y la
 * descripción del primer renglón; los importes del encabezado solo se
 * rellenan cuando el primer renglón es monetario, para respetar su CHECK.
 */
class ServicioDonaciones
{
    /**
     * Registra una donación en estado RECIBIDA.
     *
     * @param array<string, mixed> $validated
     *
     * @throws ValidationException si el donante o los renglones no son válidos
     */
    public function registrar(array $validated, int $registradoPorId): Donacion
    {
        return DB::transaction(function () use ($validated, $registradoPorId): Donacion {
            $donanteId = $this->validarDonante($validated);
            $renglones = $this->normalizarRenglones($validated);
            $this->validarRenglones($renglones);

            $primero = $renglones[0];
            $monetario = $this->primerMonetario($renglones);
            $tipoEncabezado = $primero['tipo'];

            /** @var Donacion $donacion */
            $donacion = Donacion::create([
                'donante_id' => $donanteId,
                'registrado_por_id' => $registradoPorId,
                'tipo_donacion' => $tipoEncabezado,
                'recibida_en' => $validated['recibida_en'] ?? now(),
                'descripcion' => $primero['descripcion'],
                'observaciones' => $validated['observaciones'] ?? null,
                'monto' => $tipoEncabezado === Donacion::TIPO_MONETARIA ? ($monetario['monto'] ?? null) : null,
                'moneda' => $tipoEncabezado === Donacion::TIPO_MONETARIA ? ($monetario['moneda'] ?? null) : null,
                'estado' => Donacion::ESTADO_RECIBIDA,
            ]);

            $donacion->renglones()->createMany(array_map(
                static fn (array $renglon): array => array_diff_key($renglon, ['legacy' => true]),
                $renglones
            ));

            return $donacion->load('renglones');
        });
    }

    /**
     * Decide una donación RECIBIDA. La decisión es única e irreversible y
     * abarca la donación completa, con todos sus renglones.
     *
     * @param array<string, mixed> $validated
     */
    public function decidir(Donacion $donacion, array $validated, Usuario $decide): Donacion
    {
        if (! $decide->tienePermiso('decidir_donaciones')) {
            abort(403, 'No tiene permisos para decidir donaciones.');
        }

        return DB::transaction(function () use ($donacion, $validated): Donacion {
            /** @var Donacion $bloqueada */
            $bloqueada = Donacion::query()
                ->whereKey($donacion->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! $bloqueada->puedeSerDecidida()) {
                abort(422, 'La donación ya fue decidida y no admite una nueva decisión.');
            }

            $decision = $validated['decision'];

            if (! in_array($decision, [Donacion::ESTADO_ACEPTADA, Donacion::ESTADO_RECHAZADA], true)) {
                abort(422, 'La decisión seleccionada no es válida.');
            }

            $observaciones = $validated['observaciones_decision'] ?? null;

            if ($decision === Donacion::ESTADO_RECHAZADA && ($observaciones === null || trim($observaciones) === '')) {
                abort(422, 'El rechazo exige una justificación.');
            }

            $bloqueada->update([
                'estado' => $decision,
                'decidido_por_id' => auth()->id() ?? $decide->id,
                'decidida_en' => now(),
                'observaciones_decision' => $observaciones,
            ]);

            return $bloqueada;
        });
    }

    /**
     * El donante es obligatorio y debe existir (sin contar dados de baja).
     *
     * @param array<string, mixed> $validated
     */
    private function validarDonante(array $validated): int
    {
        $donanteId = $validated['donante_id'] ?? null;

        if ($donanteId === null || $donanteId === '' || ! is_numeric($donanteId)) {
            throw ValidationException::withMessages([
                'donante_id' => 'El donante es obligatorio.',
            ]);
        }

        $existe = Donante::query()->whereKey((int) $donanteId)->exists();

        if (! $existe) {
            throw ValidationException::withMessages([
                'donante_id' => 'El donante seleccionado no existe o fue dado de baja.',
            ]);
        }

        return (int) $donanteId;
    }

    /**
     * Normaliza los renglones recibidos. El payload antiguo (sin `renglones`)
     * se convierte en un renglón equivalente para no romper la interfaz ni
     * los flujos existentes.
     *
     * @param array<string, mixed> $validated
     * @return array<int, array<string, mixed>>
     *
     * @throws ValidationException si `renglones` llega vacío
     */
    private function normalizarRenglones(array $validated): array
    {
        if (array_key_exists('renglones', $validated)) {
            $entrantes = $validated['renglones'];

            if (! is_array($entrantes) || $entrantes === []) {
                throw ValidationException::withMessages([
                    'renglones' => 'La donación debe incluir al menos un renglón.',
                ]);
            }

            $renglones = [];

            foreach (array_values($entrantes) as $renglon) {
                $renglones[] = $this->normalizarRenglon(is_array($renglon) ? $renglon : []);
            }

            return $renglones;
        }

        $tipo = (string) ($validated['tipo_donacion'] ?? '');
        $esMonetaria = $tipo === Donacion::TIPO_MONETARIA;

        return [[
            'tipo' => $tipo,
            'descripcion' => trim((string) ($validated['descripcion'] ?? '')),
            'autor' => null,
            'cantidad' => $esMonetaria ? null : 1,
            'monto' => $esMonetaria ? $this->normalizarMonto($validated['monto'] ?? null) : null,
            'moneda' => $esMonetaria ? ($validated['moneda'] ?? null) : null,
            'legacy' => true,
        ]];
    }

    /**
     * @param array<string, mixed> $renglon
     * @return array<string, mixed>
     */
    private function normalizarRenglon(array $renglon): array
    {
        $tipo = (string) ($renglon['tipo'] ?? '');
        $esMonetaria = $tipo === Donacion::TIPO_MONETARIA;

        $autor = $renglon['autor'] ?? null;
        $autor = is_string($autor) ? trim($autor) : $autor;

        return [
            'tipo' => $tipo,
            'descripcion' => trim((string) ($renglon['descripcion'] ?? '')),
            'autor' => ($autor === null || $autor === '') ? null : $autor,
            'cantidad' => $esMonetaria ? null : $this->normalizarCantidad($renglon['cantidad'] ?? null),
            'monto' => $esMonetaria ? $this->normalizarMonto($renglon['monto'] ?? null) : null,
            'moneda' => $esMonetaria ? ($renglon['moneda'] ?? null) : null,
            'legacy' => false,
        ];
    }

    private function normalizarCantidad(mixed $cantidad): ?int
    {
        if ($cantidad === null || $cantidad === '' || ! is_numeric($cantidad)) {
            return null;
        }

        $numero = (float) $cantidad;

        if (floor($numero) !== $numero) {
            return null;
        }

        return (int) $numero;
    }

    /**
     * Devuelve el importe con dos decimales o `null` si no es válido.
     */
    private function normalizarMonto(mixed $monto): ?string
    {
        if ($monto === null || $monto === '' || ! is_numeric($monto)) {
            return null;
        }

        $texto = (string) $monto;

        if (preg_match('/^\d+(\.\d{1,2})?$/', $texto) !== 1) {
            return null;
        }

        $valor = (float) $texto;

        if ($valor <= 0) {
            return null;
        }

        return number_format($valor, 2, '.', '');
    }

    /**
     * @param array<int, array<string, mixed>> $renglones
     * @return array<string, mixed>|null
     */
    private function primerMonetario(array $renglones): ?array
    {
        foreach ($renglones as $renglon) {
            if ($renglon['tipo'] === RenglonDonacion::TIPO_MONETARIA) {
                return $renglon;
            }
        }

        return null;
    }

    /**
     * Valida la regla completa de los renglones.
     *
     * @param array<int, array<string, mixed>> $renglones
     *
     * @throws ValidationException con los errores por renglón
     */
    private function validarRenglones(array $renglones): void
    {
        $errores = [];

        foreach ($renglones as $indice => $renglon) {
            $campo = "renglones.{$indice}";
            $tipo = $renglon['tipo'];

            if (! array_key_exists($tipo, RenglonDonacion::tipos())) {
                $errores["{$campo}.tipo"] = 'El tipo del renglón no es válido.';
            }

            if ($renglon['descripcion'] === '') {
                $errores["{$campo}.descripcion"] = 'La descripción del renglón es obligatoria.';
            }

            if ($tipo === RenglonDonacion::TIPO_BIBLIOGRAFICA && $renglon['autor'] === null && $renglon['legacy'] === false) {
                $errores["{$campo}.autor"] = 'El autor es obligatorio en los renglones bibliográficos.';
            }

            if ($tipo === RenglonDonacion::TIPO_BIBLIOGRAFICA || $tipo === RenglonDonacion::TIPO_ARTICULOS) {
                $cantidad = $renglon['cantidad'];

                if ($cantidad === null) {
                    $errores["{$campo}.cantidad"] = 'La cantidad debe ser un número entero entre 1 y 1000.';
                } elseif ($cantidad < RenglonDonacion::CANTIDAD_MINIMA || $cantidad > RenglonDonacion::CANTIDAD_MAXIMA) {
                    $errores["{$campo}.cantidad"] = 'La cantidad debe estar entre 1 y 1000.';
                }
            }

            if ($tipo === RenglonDonacion::TIPO_MONETARIA) {
                if ($renglon['monto'] === null) {
                    $errores["{$campo}.monto"] = 'El importe debe ser mayor que cero y admitir hasta dos decimales.';
                }

                $moneda = $renglon['moneda'];

                if ($moneda === null || $moneda === '') {
                    $errores["{$campo}.moneda"] = 'La moneda es obligatoria en los renglones monetarios.';
                } elseif (! is_string($moneda) || ! array_key_exists($moneda, RenglonDonacion::monedas())) {
                    $errores["{$campo}.moneda"] = 'La moneda seleccionada no es válida.';
                }
            }
        }

        if ($errores !== []) {
            throw ValidationException::withMessages($errores);
        }
    }
}
