<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Inspection;
use App\Models\Reading;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Inspection>
 */
class InspectionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'reading_id' => Reading::factory(),
            'inspected_by_user_id' => User::factory(),
            'inspected_at' => now(),
            'result' => Inspection::RESULT_BUENAS_CONDICIONES,
            'observations' => null,
            'corrects_inspection_id' => null,
        ];
    }

    public function withDamage(): static
    {
        return $this->state(fn (array $attributes): array => [
            'result' => Inspection::RESULT_CON_DANOS,
            'observations' => 'Se detectaron daños durante la inspección.',
        ]);
    }

    public function correcting(Inspection $original): static
    {
        return $this->state(fn (array $attributes): array => [
            'reading_id' => $original->reading_id,
            'corrects_inspection_id' => $original->id,
        ]);
    }
}
