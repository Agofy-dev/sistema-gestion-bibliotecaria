<?php

declare(strict_types=1);

namespace Tests\Feature\Sanctions;

use App\Models\Incident;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Sanction;
use App\Models\SanctionRule;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\SanctionRuleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * F5-T6 · Reglas de sanción: solo Director y solo permisos de Lector (RF-21).
 */
class SanctionRuleControllerTest extends TestCase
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

    private function permissionId(string $name): int
    {
        return Permission::query()->where('codigo', $name)->value('id');
    }

    /**
     * @param array<string, mixed> $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'conducta' => 'Hablar en voz alta en la sala',
            'gravedad' => SanctionRule::SEVERITY_BAJO,
            'tipo_medida' => SanctionRule::MEASURE_AMONESTACION,
            'dias_duracion' => null,
            'permissions' => [],
        ], $overrides);
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/sanction-rules')->assertRedirect('/login');
        $this->post('/sanction-rules', [])->assertRedirect('/login');
    }

    public function test_bibliotecario_and_lector_cannot_manage_sanction_rules(): void
    {
        foreach (['bibliotecario', 'lector'] as $roleKey) {
            $user = $this->userWithRole($roleKey);

            $this->actingAs($user)->get('/sanction-rules')->assertForbidden();
            $this->actingAs($user)->get('/sanction-rules/create')->assertForbidden();
            $this->actingAs($user)->post('/sanction-rules', $this->payload())->assertForbidden();
        }

        $this->assertSame(5, SanctionRule::count());
    }

    public function test_the_director_creates_a_rule_with_lector_permissions(): void
    {
        $director = $this->userWithRole('director');
        $permissionId = $this->permissionId('read_in_room');

        $response = $this->actingAs($director)->post('/sanction-rules', $this->payload([
            'conducta' => 'Suspensión por reincidencia',
            'gravedad' => SanctionRule::SEVERITY_ALTO,
            'tipo_medida' => SanctionRule::MEASURE_SUSPENSION_TEMPORAL,
            'dias_duracion' => 30,
            'permissions' => [$permissionId],
        ]));

        $rule = SanctionRule::query()->where('conducta', 'Suspensión por reincidencia')->firstOrFail();

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('sanction-rules.index'));

        $this->assertTrue($rule->activa);
        $this->assertSame(30, $rule->dias_duracion);
        $this->assertSame(['read_in_room'], $rule->permissions->pluck('codigo')->all());
    }

    public function test_the_duration_is_required_for_temporary_suspension(): void
    {
        $director = $this->userWithRole('director');

        $this->actingAs($director)->post('/sanction-rules', $this->payload([
            'tipo_medida' => SanctionRule::MEASURE_SUSPENSION_TEMPORAL,
            'dias_duracion' => null,
        ]))->assertSessionHasErrors('dias_duracion');

        $this->assertSame(5, SanctionRule::count());
    }

    public function test_the_severity_must_be_a_valid_domain_value(): void
    {
        $director = $this->userWithRole('director');

        $this->actingAs($director)->post('/sanction-rules', $this->payload([
            'gravedad' => 'CRITICO',
        ]))->assertSessionHasErrors('gravedad');

        $this->assertSame(5, SanctionRule::count());
    }

    public function test_the_measure_type_must_be_a_valid_domain_value(): void
    {
        $director = $this->userWithRole('director');

        $this->actingAs($director)->post('/sanction-rules', $this->payload([
            'tipo_medida' => 'EXPULSION',
        ]))->assertSessionHasErrors('tipo_medida');

        $this->assertSame(5, SanctionRule::count());
    }

    public function test_the_duration_is_discarded_for_other_measures(): void
    {
        $director = $this->userWithRole('director');

        $this->actingAs($director)->post('/sanction-rules', $this->payload([
            'conducta' => 'Amonestación sin duración',
            'tipo_medida' => SanctionRule::MEASURE_AMONESTACION,
            'dias_duracion' => 10,
        ]))->assertSessionHasNoErrors();

        $rule = SanctionRule::query()->where('conducta', 'Amonestación sin duración')->firstOrFail();
        $this->assertNull($rule->dias_duracion);
    }

    public function test_a_staff_permission_cannot_be_restricted(): void
    {
        $director = $this->userWithRole('director');

        $this->actingAs($director)->post('/sanction-rules', $this->payload([
            'permissions' => [$this->permissionId('manage_books')],
        ]))->assertSessionHasErrors('permissions.0');

        $this->assertSame(5, SanctionRule::count());
    }

    public function test_the_director_sees_index_create_and_edit_views(): void
    {
        $director = $this->userWithRole('director');
        $rule = SanctionRule::query()->where('activa', true)->firstOrFail();

        $this->actingAs($director)->get('/sanction-rules')
            ->assertOk()
            ->assertSee('Reglas de sanción');

        $this->actingAs($director)->get('/sanction-rules/create')
            ->assertOk()
            ->assertSee('Registrar regla de sanción')
            ->assertSee('Lectura en sala');

        $this->actingAs($director)->get(route('sanction-rules.edit', $rule))
            ->assertOk()
            ->assertSee('Editar regla de sanción');
    }

    public function test_editing_can_deactivate_a_rule_with_sanctions_without_deleting_it(): void
    {
        $director = $this->userWithRole('director');
        $rule = SanctionRule::factory()->create(['conducta' => 'Conducta con antecedentes']);

        Sanction::factory()->fromRule($rule)->create([
            'incidencia_id' => Incident::factory()->sanctioned()->create()->id,
        ]);

        $this->assertFalse(Route::has('sanction-rules.destroy'));

        $this->actingAs($director)->put(route('sanction-rules.update', $rule), $this->payload([
            'conducta' => 'Conducta con antecedentes',
            'activa' => 0,
        ]))->assertSessionHasNoErrors()->assertRedirect(route('sanction-rules.index'));

        $rule->refresh();

        $this->assertFalse($rule->activa);
        $this->assertSame(1, $rule->sanctions()->count());
        $this->assertSame(6, SanctionRule::query()->count());
    }

    public function test_the_index_filters_by_severity(): void
    {
        $director = $this->userWithRole('director');

        $response = $this->actingAs($director)->get('/sanction-rules?gravedad=ALTO');

        $response->assertOk();
        $response->assertSee('Reincidencia en daños');
        $response->assertSee('Sustraer un ejemplar');
        $response->assertDontSee('Uso indebido de la sala');
    }
}
