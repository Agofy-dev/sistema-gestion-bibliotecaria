<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Permission;
use App\Models\SanctionRule;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SanctionRule>
 */
class SanctionRuleFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'conduct' => $this->faker->unique()->sentence(4),
            'severity' => SanctionRule::SEVERITY_BAJO,
            'measure_type' => SanctionRule::MEASURE_AMONESTACION,
            'duration_days' => null,
            'is_active' => true,
        ];
    }

    public function suspension(int $days = 30): static
    {
        return $this->state(fn (array $attributes): array => [
            'severity' => SanctionRule::SEVERITY_ALTO,
            'measure_type' => SanctionRule::MEASURE_SUSPENSION_TEMPORAL,
            'duration_days' => $days,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }

    public function restricting(Permission ...$permissions): static
    {
        return $this->afterCreating(function (SanctionRule $rule) use ($permissions): void {
            $rule->permissions()->sync(array_map(
                static fn (Permission $permission): int => $permission->id,
                $permissions
            ));
        });
    }
}
