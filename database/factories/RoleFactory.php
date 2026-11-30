<?php

namespace Database\Factories;

use App\Models\Role;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Role>
 */
class RoleFactory extends Factory
{
    protected static int $counter = 0;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        self::$counter++;

        return [
            'name' => 'role_'.self::$counter.'_'.strtolower(fake()->unique()->bothify('####')),
            'description' => fake()->sentence(),
        ];
    }
}
