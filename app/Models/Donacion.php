<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Donacion extends Model
{
    use HasFactory, LogsActivity;

    protected $table = 'donaciones';

    public const TIPO_BIBLIOGRAFICA = 'BIBLIOGRAFICA';
    public const TIPO_ARTICULOS = 'ARTICULOS';
    public const TIPO_MONETARIA = 'MONETARIA';

    public const ESTADO_RECIBIDA = 'RECIBIDA';
    public const ESTADO_ACEPTADA = 'ACEPTADA';
    public const ESTADO_RECHAZADA = 'RECHAZADA';

    public const MONEDA_BOLIVARES = 'BOLIVARES';
    public const MONEDA_DOLARES = 'DOLARES';
    public const MONEDA_EUROS = 'EUROS';

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'donante_id',
        'registrado_por_id',
        'tipo_donacion',
        'recibida_en',
        'descripcion',
        'observaciones',
        'monto',
        'moneda',
        'estado',
        'decidido_por_id',
        'decidida_en',
        'observaciones_decision',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'recibida_en' => 'datetime',
            'decidida_en' => 'datetime',
            'monto' => 'decimal:2',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly([
                'tipo_donacion',
                'descripcion',
                'monto',
                'moneda',
                'estado',
                'decidido_por_id',
                'decidida_en',
                'observaciones_decision',
            ])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    /**
     * @return array<string, string>
     */
    public static function tipos(): array
    {
        return [
            self::TIPO_BIBLIOGRAFICA => 'Bibliográfica',
            self::TIPO_ARTICULOS => 'Artículos',
            self::TIPO_MONETARIA => 'Monetaria',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function estados(): array
    {
        return [
            self::ESTADO_RECIBIDA => 'Recibida',
            self::ESTADO_ACEPTADA => 'Aceptada',
            self::ESTADO_RECHAZADA => 'Rechazada',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function monedas(): array
    {
        return [
            self::MONEDA_BOLIVARES => 'Bolívares',
            self::MONEDA_DOLARES => 'Dólares',
            self::MONEDA_EUROS => 'Euros',
        ];
    }

    public function etiquetaTipo(): string
    {
        return self::tipos()[$this->tipo_donacion] ?? $this->tipo_donacion;
    }

    public function etiquetaEstado(): string
    {
        return self::estados()[$this->estado] ?? $this->estado;
    }

    public function etiquetaMoneda(): ?string
    {
        if ($this->moneda === null) {
            return null;
        }

        return self::monedas()[$this->moneda] ?? $this->moneda;
    }

    public function estaRecibida(): bool
    {
        return $this->estado === self::ESTADO_RECIBIDA;
    }

    public function estaAceptada(): bool
    {
        return $this->estado === self::ESTADO_ACEPTADA;
    }

    public function estaRechazada(): bool
    {
        return $this->estado === self::ESTADO_RECHAZADA;
    }

    public function esMonetaria(): bool
    {
        return $this->tipo_donacion === self::TIPO_MONETARIA;
    }

    public function puedeSerDecidida(): bool
    {
        return $this->estaRecibida();
    }

    /**
     * @param Builder<Donacion> $query
     * @return Builder<Donacion>
     */
    public function scopePorEstado(Builder $query, ?string $estado): Builder
    {
        if ($estado === null || $estado === '') {
            return $query;
        }

        return $query->where('estado', $estado);
    }

    /**
     * Donaciones que pueden originar ejemplares (RF-12).
     *
     * Una donación mixta puede tener el encabezado con otro tipo, por lo que
     * también se consideran los renglones bibliográficos. Las donaciones
     * previas sin renglones conservan la regla del encabezado.
     *
     * @param Builder<Donacion> $query
     * @return Builder<Donacion>
     */
    public function scopeAceptadasBibliograficas(Builder $query): Builder
    {
        return $query
            ->where('estado', self::ESTADO_ACEPTADA)
            ->where(function (Builder $inner): void {
                $inner->whereHas('renglones', function (Builder $renglon): void {
                    $renglon->where('tipo', self::TIPO_BIBLIOGRAFICA);
                })->orWhere(function (Builder $legacy): void {
                    $legacy->where('tipo_donacion', self::TIPO_BIBLIOGRAFICA)
                        ->whereDoesntHave('renglones');
                });
            });
    }

    /**
     * ¿La donación incluye al menos un renglón bibliográfico?
     */
    public function tieneRenglonBibliografico(): bool
    {
        return $this->renglones->contains(
            static fn (RenglonDonacion $renglon): bool => $renglon->esBibliografica()
        );
    }

    /**
     * Tipos presentes en los renglones, con su etiqueta y cuántos hay.
     *
     * Las donaciones anteriores al Frente 6 no tienen renglones: en ese caso
     * el resumen queda vacío y las vistas conservan el encabezado.
     *
     * @return array<string, array{etiqueta: string, cantidad: int}>
     */
    public function resumenTiposRenglones(): array
    {
        $resumen = [];

        foreach ($this->renglones as $renglon) {
            $tipo = $renglon->tipo;

            if (! isset($resumen[$tipo])) {
                $resumen[$tipo] = [
                    'etiqueta' => $renglon->etiquetaTipo(),
                    'cantidad' => 0,
                ];
            }

            $resumen[$tipo]['cantidad']++;
        }

        return $resumen;
    }

    /**
     * Total monetario de los renglones agrupado por moneda.
     *
     * Si la donación no tiene renglones se conserva el importe del encabezado
     * (payload antiguo). Una donación mixta puede tener importes en varias
     * monedas y se muestran por separado, sin sumarlos entre sí.
     *
     * @return array<string, float>
     */
    public function importesMonetarios(): array
    {
        $importes = [];

        foreach ($this->renglones as $renglon) {
            if (! $renglon->esMonetaria() || $renglon->monto === null || $renglon->moneda === null) {
                continue;
            }

            $importes[$renglon->moneda] = ($importes[$renglon->moneda] ?? 0.0) + (float) $renglon->monto;
        }

        if ($importes === [] && $this->renglones->isEmpty() && $this->esMonetaria() && $this->monto !== null && $this->moneda !== null) {
            $importes[$this->moneda] = (float) $this->monto;
        }

        return $importes;
    }

    /**
     * @param Builder<Donacion> $query
     * @return Builder<Donacion>
     */
    public function scopePorTipo(Builder $query, ?string $tipo): Builder
    {
        if ($tipo === null || $tipo === '') {
            return $query;
        }

        return $query->where('tipo_donacion', $tipo);
    }

    /**
     * Busca por nombre del donante, descripción de la donación o de sus renglones.
     *
     * @param Builder<Donacion> $query
     * @return Builder<Donacion>
     */
    public function scopeBuscar(Builder $query, ?string $busqueda): Builder
    {
        if ($busqueda === null || trim($busqueda) === '') {
            return $query;
        }

        $patron = '%'.mb_strtolower(addcslashes(trim($busqueda), '%_\\'), 'UTF-8').'%';

        return $query->where(function (Builder $inner) use ($patron): void {
            $inner->whereRaw("LOWER(descripcion) LIKE ? ESCAPE '\\'", [$patron])
                ->orWhereHas('donante', function (Builder $donanteQuery) use ($patron): void {
                    $donanteQuery->whereRaw("LOWER(nombre) LIKE ? ESCAPE '\\'", [$patron]);
                })
                ->orWhereHas('renglones', function (Builder $renglonQuery) use ($patron): void {
                    $renglonQuery->whereRaw("LOWER(descripcion) LIKE ? ESCAPE '\\'", [$patron]);
                });
        });
    }

    public function donante(): BelongsTo
    {
        return $this->belongsTo(Donante::class, 'donante_id')->withTrashed();
    }

    public function registradoPor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'registrado_por_id')->withTrashed();
    }

    public function decididoPor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'decidido_por_id')->withTrashed();
    }

    public function ejemplares(): HasMany
    {
        return $this->hasMany(Ejemplar::class, 'donacion_id');
    }

    /**
     * @return HasMany<RenglonDonacion, Donacion>
     */
    public function renglones(): HasMany
    {
        return $this->hasMany(RenglonDonacion::class, 'donacion_id');
    }
}
