<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Inspección física de una lectura (RN-04).
 *
 * La inspección original cierra la lectura y sella `finalizada_en`. Una
 * corrección es otra inspección que apunta a la original; cada original se
 * corrige una sola vez y solo dentro de la misma lectura. La inspección
 * "válida" es la que ninguna otra corrige.
 *
 * @property int $id
 * @property int $lectura_id
 * @property int $inspeccionado_por_id
 * @property \Illuminate\Support\Carbon $inspeccionada_en
 * @property string $resultado
 * @property string|null $observaciones
 * @property int|null $corrige_inspeccion_id
 * @property-read Lectura $lectura
 * @property-read Usuario $inspeccionadoPor
 * @property-read Inspeccion|null $corrige
 * @property-read Inspeccion|null $correcciones
 *
 * @method static Builder<Inspeccion> validas()
 * @method static Builder<Inspeccion> originales()
 */
class Inspeccion extends Model
{
    use HasFactory;

    protected $table = 'inspecciones';

    public const RESULTADO_BUENAS_CONDICIONES = 'BUENAS_CONDICIONES';
    public const RESULTADO_CON_DANOS = 'CON_DAÑOS';

    /**
     * @var array<string, string>
     */
    public const RESULTADOS = [
        self::RESULTADO_BUENAS_CONDICIONES => 'Buenas condiciones',
        self::RESULTADO_CON_DANOS => 'Con daños',
    ];

    protected $fillable = [
        'lectura_id',
        'inspeccionado_por_id',
        'inspeccionada_en',
        'resultado',
        'observaciones',
        'corrige_inspeccion_id',
    ];

    protected function casts(): array
    {
        return [
            'inspeccionada_en' => 'datetime',
        ];
    }

    public function lectura(): BelongsTo
    {
        return $this->belongsTo(Lectura::class, 'lectura_id');
    }

    public function inspeccionadoPor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'inspeccionado_por_id')->withTrashed();
    }

    /**
     * Inspección original que esta corrige.
     */
    public function corrige(): BelongsTo
    {
        return $this->belongsTo(self::class, 'corrige_inspeccion_id');
    }

    /**
     * Corrección aplicada a esta inspección (si existe).
     *
     * El esquema impone una única corrección por original, por eso la relación
     * devuelve un solo registro.
     */
    public function correcciones(): HasOne
    {
        return $this->hasOne(self::class, 'corrige_inspeccion_id');
    }

    /**
     * Inspecciones que ninguna otra corrige.
     *
     * @param Builder<Inspeccion> $query
     * @return Builder<Inspeccion>
     */
    public function scopeValidas(Builder $query): Builder
    {
        return $query->whereDoesntHave('correcciones');
    }

    /**
     * Inspecciones originales (no son corrección de otra).
     *
     * @param Builder<Inspeccion> $query
     * @return Builder<Inspeccion>
     */
    public function scopeOriginales(Builder $query): Builder
    {
        return $query->whereNull('corrige_inspeccion_id');
    }

    public function esCorreccion(): bool
    {
        return $this->corrige_inspeccion_id !== null;
    }

    public function esValida(): bool
    {
        return ! $this->correcciones()->exists();
    }

    public function etiquetaResultado(): string
    {
        return self::RESULTADOS[$this->resultado] ?? $this->resultado;
    }

    /**
     * @return array<string, string>
     */
    public static function resultados(): array
    {
        return self::RESULTADOS;
    }
}
