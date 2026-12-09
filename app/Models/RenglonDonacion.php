<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\Rule;

/**
 * Renglón de una donación (Frente 6).
 *
 * Cada donación agrupa uno o varios renglones: bibliográficos (título y
 * autor), artículos (nombre) o monetarios (importe y moneda). Las cantidades
 * de libros y artículos son enteros entre 1 y 1000; el importe monetario es
 * mayor que cero con hasta dos decimales.
 *
 * @property int $id
 * @property int $donacion_id
 * @property string $tipo
 * @property string $descripcion
 * @property string|null $autor
 * @property int|null $cantidad
 * @property string|null $monto
 * @property string|null $moneda
 */
class RenglonDonacion extends Model
{
    use HasFactory;

    protected $table = 'renglones_donacion';

    public const TIPO_BIBLIOGRAFICA = Donacion::TIPO_BIBLIOGRAFICA;
    public const TIPO_ARTICULOS = Donacion::TIPO_ARTICULOS;
    public const TIPO_MONETARIA = Donacion::TIPO_MONETARIA;

    /** Cantidad mínima de libros o artículos por renglón. */
    public const CANTIDAD_MINIMA = 1;

    /** Cantidad máxima de libros o artículos por renglón. */
    public const CANTIDAD_MAXIMA = 1000;

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'donacion_id',
        'tipo',
        'descripcion',
        'autor',
        'cantidad',
        'monto',
        'moneda',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'cantidad' => 'integer',
            'monto' => 'decimal:2',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function tipos(): array
    {
        return Donacion::tipos();
    }

    /**
     * @return array<string, string>
     */
    public static function monedas(): array
    {
        return Donacion::monedas();
    }

    /**
     * Reglas de validación de un renglón individual.
     *
     * Las reglas cruzadas (autor exigido en bibliográficas, cantidad exigida
     * en libros y artículos, importe y moneda exigidos en monetarias) se
     * comprueban en `ServicioDonaciones` y en `GuardarDonacionRequest`.
     *
     * @return array<string, array<int, mixed>>
     */
    public static function reglas(): array
    {
        return [
            'tipo' => ['required', 'string', Rule::in(array_keys(self::tipos()))],
            'descripcion' => ['required', 'string', 'max:5000'],
            'autor' => ['nullable', 'string', 'max:150'],
            'cantidad' => [
                'nullable',
                'integer',
                'between:'.self::CANTIDAD_MINIMA.','.self::CANTIDAD_MAXIMA,
            ],
            'monto' => ['nullable', 'numeric', 'gt:0', 'decimal:0,2'],
            'moneda' => ['nullable', 'string', Rule::in(array_keys(self::monedas()))],
        ];
    }

    public function etiquetaTipo(): string
    {
        return self::tipos()[$this->tipo] ?? $this->tipo;
    }

    public function etiquetaMoneda(): ?string
    {
        if ($this->moneda === null) {
            return null;
        }

        return self::monedas()[$this->moneda] ?? $this->moneda;
    }

    public function esBibliografica(): bool
    {
        return $this->tipo === self::TIPO_BIBLIOGRAFICA;
    }

    public function esArticulo(): bool
    {
        return $this->tipo === self::TIPO_ARTICULOS;
    }

    public function esMonetaria(): bool
    {
        return $this->tipo === self::TIPO_MONETARIA;
    }

    /**
     * Los libros y artículos se cuentan; el dinero se importa.
     */
    public function llevaCantidad(): bool
    {
        return $this->esBibliografica() || $this->esArticulo();
    }

    /**
     * @param Builder<RenglonDonacion> $query
     * @return Builder<RenglonDonacion>
     */
    public function scopeBibliograficos(Builder $query): Builder
    {
        return $query->where('tipo', self::TIPO_BIBLIOGRAFICA);
    }

    /**
     * @param Builder<RenglonDonacion> $query
     * @return Builder<RenglonDonacion>
     */
    public function scopePorTipo(Builder $query, ?string $tipo): Builder
    {
        if ($tipo === null || $tipo === '') {
            return $query;
        }

        return $query->where('tipo', $tipo);
    }

    public function donacion(): BelongsTo
    {
        return $this->belongsTo(Donacion::class, 'donacion_id');
    }
}
