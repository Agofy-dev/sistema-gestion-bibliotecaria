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
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        self::$counter++;

        $module = 'module_'.self::$counter.'_'.strtolower(fake()->unique()->bothify('####'));
        $action = fake()->randomElement(['create', 'read', 'update', 'delete']);

        return [
            'name' => "{$module}.{$action}",
            'module' => $module,
            'action' => $action,
        ];
    }
}
