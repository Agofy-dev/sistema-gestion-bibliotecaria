<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Incident;
use App\Models\Sanction;
use App\Models\SanctionRule;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Sanction>
 */
class SanctionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'incident_id' => Incident::factory()->sanctioned(),
            'sanction_rule_id' => SanctionRule::factory(),
            'decided_by_user_id' => User::factory(),
            'applied_at' => now(),
            'status' => Sanction::STATUS_VIGENTE,
            'expires_at' => null,
            'closed_at' => null,
            'closed_by_user_id' => null,
            'conduct_snapshot' => 'Conducta de prueba',
            'severity_snapshot' => SanctionRule::SEVERITY_BAJO,
            'measure_snapshot' => SanctionRule::MEASURE_AMONESTACION,
            'duration_days_snapshot' => null,
        ];
    }

    public function activeSanction(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => Sanction::STATUS_VIGENTE,
            'closed_at' => null,
            'closed_by_user_id' => null,
        ]);
    }

    public function closedSanction(string $status = Sanction::STATUS_CUMPLIDA): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => $status,
            'closed_at' => now(),
            'closed_by_user_id' => User::factory(),
        ]);
    }

    public function lifted(): static
    {
        return $this->closedSanction(Sanction::STATUS_LEVANTADA);
    }

    public function forIncident(Incident $incident): static
    {
        return $this->state(fn (array $attributes): array => [
            'incident_id' => $incident->id,
        ]);
    }

    public function fromRule(SanctionRule $rule): static
    {
        return $this->state(fn (array $attributes): array => [
            'sanction_rule_id' => $rule->id,
            'conduct_snapshot' => $rule->conduct,
            'severity_snapshot' => $rule->severity,
            'measure_snapshot' => $rule->measure_type,
            'duration_days_snapshot' => $rule->duration_days,
        ]);
    }
}
