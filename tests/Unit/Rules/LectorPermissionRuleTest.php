<?php

declare(strict_types=1);

namespace Tests\Unit\Rules;

use App\Models\Permiso;
use App\Rules\LectorPermissionRule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

/**
 * F5-T2 · Solo los permisos de nivel Lector pueden restringirse (RF-20).
 */
class LectorPermissionRuleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param array<int, int> $permissionIds
     */
    private function validate(array $permissionIds): \Illuminate\Contracts\Validation\Validator
    {
        return Validator::make(
            ['permissions' => $permissionIds],
            ['permissions' => ['array'], 'permissions.*' => [new LectorPermissionRule]],
        );
    }

    public function test_the_five_lector_permissions_are_accepted(): void
    {
        $ids = collect(Permiso::PERMISOS_LECTOR)
            ->map(fn (string $name): int => Permiso::factory()->create(['codigo' => $name])->id)
            ->all();

        $this->assertTrue($this->validate($ids)->passes());
    }

    public function test_a_staff_permission_is_rejected(): void
    {
        $staff = Permiso::factory()->create(['codigo' => 'gestionar_libros']);

        $validator = $this->validate([$staff->id]);

        $this->assertTrue($validator->fails());
        $this->assertSame(
            ['Solo pueden restringirse permisos de nivel Lector.'],
            $validator->errors()->get('permissions.0')
        );
    }

    public function test_a_mix_of_lector_and_staff_permissions_is_rejected(): void
    {
        $lector = Permiso::factory()->create(['codigo' => 'leer_en_sala']);
        $staff = Permiso::factory()->create(['codigo' => 'gestionar_reportes']);

        $this->assertTrue($this->validate([$lector->id, $staff->id])->fails());
    }
}
