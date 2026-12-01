<?php

namespace Database\Factories;

use App\Models\Permiso;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Permiso>
 */
class PermisoFactory extends Factory
{
    protected static int $contador = 0;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        self::$contador++;

        return [
            'codigo' => 'permiso_'.self::$contador.'_'.strtolower(fake()->unique()->bothify('####')),
            'descripcion' => fake()->sentence(),
        ];
    }
}
