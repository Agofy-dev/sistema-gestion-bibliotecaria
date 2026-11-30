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
            'conducta' => $this->faker->unique()->sentence(4),
            'gravedad' => SanctionRule::SEVERITY_BAJO,
            'tipo_medida' => SanctionRule::MEASURE_AMONESTACION,
            'dias_duracion' => null,
            'activa' => true,
        ];
    }

    public function suspension(int $days = 30): static
    {
        return $this->state(fn (array $attributes): array => [
            'gravedad' => SanctionRule::SEVERITY_ALTO,
            'tipo_medida' => SanctionRule::MEASURE_SUSPENSION_TEMPORAL,
            'dias_duracion' => $days,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'activa' => false,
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
