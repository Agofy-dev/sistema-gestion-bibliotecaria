<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Location extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'code',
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

    public function bookCases(): HasMany
    {
        return $this->hasMany(BookCase::class);
    }
}
