<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Models\Fine;
use App\Models\User;
use App\Services\FineService;
use App\Services\UserService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

/**
 * F4-T8 · Las sanciones legadas conservan su comportamiento tras dividir
 * `LoanService` en `FineService`.
 */
class FineServiceTest extends TestCase
{
    use RefreshDatabase;

    private function service(): FineService
    {
        return new FineService(new UserService);
    }

    public function test_create_monetary_fine_without_suspension(): void
    {
        $user = User::factory()->create();

        $fine = $this->service()->create([
            'user_id' => $user->id,
            'tipo' => Fine::TYPE_MONETARY,
            'monto' => 50,
            'motivo' => 'Multa unitaria',
            'status' => Fine::STATUS_PENDING,
            'created_by' => $user->id,
        ]);

        $this->assertSame(Fine::STATUS_PENDING, $fine->status);
        $this->assertNull($user->refresh()->suspended_until);
    }

    public function test_pay_then_waive_aborts_422(): void
    {
        $user = User::factory()->create();
        $fine = Fine::factory()->activa()->monetaria()->forUser($user)->create(['created_by' => $user->id]);

        $this->service()->pay($fine);
        $this->assertSame(Fine::STATUS_PAID, $fine->refresh()->status);

        $this->expectException(HttpException::class);
        $this->service()->waive($fine->refresh());
    }

    public function test_update_fine_transfers_suspension_between_users(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        $fine = $this->service()->create([
            'user_id' => $userA->id,
            'tipo' => Fine::TYPE_TEMPORARY_SUSPENSION,
            'dias_suspension' => 10,
            'motivo' => 'Temporal',
            'status' => Fine::STATUS_ACTIVE,
            'created_by' => $userA->id,
        ]);

        $this->assertNotNull($userA->refresh()->suspended_until);

        $this->service()->update(Fine::findOrFail($fine->id), [
            'user_id' => $userB->id,
            'tipo' => Fine::TYPE_TEMPORARY_SUSPENSION,
            'dias_suspension' => 10,
            'status' => Fine::STATUS_ACTIVE,
        ]);

        $this->assertNull($userA->refresh()->suspended_until);
        $this->assertNotNull($userB->refresh()->suspended_until);
    }

    public function test_delete_fine_recalculates_the_suspension(): void
    {
        $user = User::factory()->create();

        $fine = $this->service()->create([
            'user_id' => $user->id,
            'tipo' => Fine::TYPE_TEMPORARY_SUSPENSION,
            'dias_suspension' => 5,
            'motivo' => 'Temporal',
            'status' => Fine::STATUS_ACTIVE,
            'created_by' => $user->id,
        ]);

        $this->assertNotNull($user->refresh()->suspended_until);

        $this->service()->delete($fine);

        $this->assertNull($user->refresh()->suspended_until);
        $this->assertSoftDeleted('fines', ['id' => $fine->id]);
    }
}
