<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Donor extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'status',
        'disable',
    ];

    protected function casts(): array
    {
        return [
            'status' => 'boolean',
            'disable' => 'boolean',
        ];
    }

    // Relaciones transaccionales futuras (p. ej. donations):
    // public function donations(): HasMany
    // {
    //     return $this->hasMany(Donation::class);
    // }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }
}
