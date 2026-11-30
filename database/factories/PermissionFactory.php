<?php

namespace Database\Factories;

use App\Models\Permission;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Permission>
 */
class PermissionFactory extends Factory
{
    protected static int $counter = 0;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        self::$counter++;

        return [
            'codigo' => 'permission_'.self::$counter.'_'.strtolower(fake()->unique()->bothify('####')),
            'descripcion' => fake()->sentence(),
        ];
    }
}
