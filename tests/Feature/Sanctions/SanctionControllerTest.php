<?php

declare(strict_types=1);

namespace Tests\Feature\Sanctions;

use App\Models\Incident;
use App\Models\Role;
use App\Models\Sanction;
use App\Models\SanctionRule;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\SanctionRuleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * F5-T7 · HTTP de sanciones: solo Director aplica y cierra (RN-10).
 */
class SanctionControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->seed(PermissionSeeder::class);
        $this->seed(RolePermissionSeeder::class);
        $this->seed(SanctionRuleSeeder::class);
    }

    private function userWithRole(string $roleKey): User
    {
        return User::factory()->create([
            'rol_id' => Role::byKey($roleKey)->id,
        ]);
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/sanctions')->assertRedirect('/login');
        $this->post('/sanctions', [])->assertRedirect('/login');
    }

    public function test_bibliotecario_and_lector_cannot_manage_sanctions(): void
    {
        $incident = Incident::factory()->pendingIncident()->create();
        $rule = SanctionRule::factory()->create();

        foreach (['bibliotecario', 'lector'] as $roleKey) {
            $user = $this->userWithRole($roleKey);

            $this->actingAs($user)->get('/sanctions')->assertForbidden();
            $this->actingAs($user)->post('/sanctions', [
                'incidencia_id' => $incident->id,
                'regla_sancion_id' => $rule->id,
            ])->assertForbidden();
        }

        $this->assertSame(0, Sanction::count());
    }

    public function test_the_director_applies_a_sanction_from_an_incident(): void
    {
        $director = $this->userWithRole('director');
        $incident = Incident::factory()->pendingIncident()->create();
        $rule = SanctionRule::query()->where('conducta', 'Reincidencia en daños')->firstOrFail();

        $response = $this->actingAs($director)->post('/sanctions', [
            'incidencia_id' => $incident->id,
            'regla_sancion_id' => $rule->id,
        ]);

        $sanction = Sanction::firstOrFail();

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('sanctions.show', $sanction));

        $this->assertSame($incident->id, $sanction->incidencia_id);
        $this->assertSame($director->id, $sanction->decidido_por_id);
        $this->assertSame(Sanction::STATUS_VIGENTE, $sanction->estado);
        $this->assertNotNull($sanction->vence_en);
        $this->assertSame(Incident::STATUS_SANCIONADA, $incident->fresh()->estado);
        $this->assertSame(['read_in_room'], $sanction->permissions->pluck('codigo')->all());
    }

    public function test_a_second_sanction_for_the_same_incident_returns_422(): void
    {
        $director = $this->userWithRole('director');
        $incident = Incident::factory()->pendingIncident()->create();
        $rule = SanctionRule::factory()->create();

        $this->actingAs($director)->post('/sanctions', [
            'incidencia_id' => $incident->id,
            'regla_sancion_id' => $rule->id,
        ])->assertSessionHasNoErrors();

        $this->actingAs($director)->post('/sanctions', [
            'incidencia_id' => $incident->id,
            'regla_sancion_id' => $rule->id,
        ])->assertSessionHasErrors('incidencia_id');

        $this->assertSame(1, Sanction::count());
    }

    public function test_an_inactive_rule_returns_422(): void
    {
        $director = $this->userWithRole('director');
        $incident = Incident::factory()->pendingIncident()->create();
        $rule = SanctionRule::factory()->inactive()->create();

        $this->actingAs($director)->post('/sanctions', [
            'incidencia_id' => $incident->id,
            'regla_sancion_id' => $rule->id,
        ])->assertSessionHasErrors('regla_sancion_id');

        $this->assertSame(0, Sanction::count());
    }

    public function test_the_director_closes_a_sanction_and_the_seal_is_kept(): void
    {
        $director = $this->userWithRole('director');
        $incident = Incident::factory()->sanctioned()->create();
        $sanction = Sanction::factory()->forIncident($incident)->activeSanction()->create();

        $this->actingAs($director)->patch(route('sanctions.close', $sanction), [
            'outcome' => Sanction::STATUS_CUMPLIDA,
        ])->assertSessionHasNoErrors()->assertRedirect(route('sanctions.show', $sanction));

        $sanction->refresh();

        $this->assertSame(Sanction::STATUS_CUMPLIDA, $sanction->estado);
        $this->assertNotNull($sanction->cerrada_en);
        $this->assertSame($director->id, $sanction->cerrado_por_id);
    }

    public function test_an_invalid_outcome_returns_422(): void
    {
        $director = $this->userWithRole('director');
        $sanction = Sanction::factory()->activeSanction()->create();

        $this->actingAs($director)->patch(route('sanctions.close', $sanction), [
            'outcome' => 'OTRO',
        ])->assertSessionHasErrors('outcome');
    }

    public function test_the_director_sees_the_index_and_show_views(): void
    {
        $director = $this->userWithRole('director');
        $sanction = Sanction::factory()->activeSanction()->create();

        $this->actingAs($director)->get('/sanctions')
            ->assertOk()
            ->assertSee('Sanciones');

        $this->actingAs($director)->get(route('sanctions.show', $sanction))
            ->assertOk()
            ->assertSee('Detalle de la sanción')
            ->assertSee('Instantánea de la regla aplicada');
    }

    public function test_the_incident_show_now_offers_the_sanction_form(): void
    {
        $director = $this->userWithRole('director');
        $incident = Incident::factory()->pendingIncident()->create();

        $this->actingAs($director)->get(route('incidents.show', $incident))
            ->assertOk()
            ->assertSee('Registrar sanción')
            ->assertSee('Aplicar sanción');
    }
}
