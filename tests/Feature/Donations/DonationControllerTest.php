<?php

declare(strict_types=1);

namespace Tests\Feature\Donations;

use App\Models\Donation;
use App\Models\Donor;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class DonationControllerTest extends TestCase
{
    use RefreshDatabase;

    private function createUserWithRole(string $roleKey): User
    {
        $this->seed(RoleSeeder::class);
        $this->seed(PermissionSeeder::class);
        $this->seed(RolePermissionSeeder::class);

        return User::factory()->create([
            'role_id' => Role::byKey($roleKey)->id,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function donationPayload(array $overrides = []): array
    {
        return array_merge([
            'donor_id' => Donor::factory()->create()->id,
            'donation_type' => Donation::TYPE_BIBLIOGRAFICA,
            'received_at' => '2026-11-30',
            'description' => 'Lote de libros donados.',
            'observations' => 'Entrega en la recepción.',
        ], $overrides);
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/donations')->assertRedirect('/login');
    }

    public function test_lector_cannot_access_the_module(): void
    {
        $lector = $this->createUserWithRole('lector');
        $donation = Donation::factory()->create();

        $this->actingAs($lector)->get('/donations')->assertForbidden();
        $this->actingAs($lector)->post('/donations', $this->donationPayload())->assertForbidden();
        $this->actingAs($lector)
            ->patch("/donations/{$donation->id}/decide", ['decision' => Donation::STATUS_ACEPTADA])
            ->assertForbidden();

        $this->assertDatabaseCount('donations', 1);
        $this->assertSame(Donation::STATUS_RECIBIDA, $donation->fresh()->status);
    }

    public function test_bibliotecario_can_register_a_donation_as_received(): void
    {
        $bibliotecario = $this->createUserWithRole('admin');
        $donor = Donor::factory()->create();

        $response = $this->actingAs($bibliotecario)
            ->post('/donations', $this->donationPayload(['donor_id' => $donor->id]));

        $response->assertSessionHasNoErrors()->assertRedirect();

        $donation = Donation::firstOrFail();

        $this->assertSame(Donation::STATUS_RECIBIDA, $donation->status);
        $this->assertSame($bibliotecario->id, $donation->registered_by_user_id);
        $this->assertSame($donor->id, $donation->donor_id);
        $this->assertNull($donation->decided_by_user_id);
        $this->assertNull($donation->decided_at);
    }

    public function test_bibliotecario_cannot_decide_a_donation(): void
    {
        $bibliotecario = $this->createUserWithRole('admin');
        $donation = Donation::factory()->create();

        $this->actingAs($bibliotecario)
            ->patch("/donations/{$donation->id}/decide", [
                'decision' => Donation::STATUS_ACEPTADA,
            ])
            ->assertForbidden();

        $this->assertSame(Donation::STATUS_RECIBIDA, $donation->fresh()->status);
        $this->assertNull($donation->fresh()->decided_at);
    }

    public function test_director_can_accept_a_donation(): void
    {
        $director = $this->createUserWithRole('super_admin');
        $donation = Donation::factory()->create();

        $response = $this->actingAs($director)
            ->patch("/donations/{$donation->id}/decide", [
                'decision' => Donation::STATUS_ACEPTADA,
                'decision_observations' => 'Cumple los criterios.',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('donations.show', $donation));

        $donation->refresh();

        $this->assertSame(Donation::STATUS_ACEPTADA, $donation->status);
        $this->assertSame($director->id, $donation->decided_by_user_id);
        $this->assertNotNull($donation->decided_at);
        $this->assertSame('Cumple los criterios.', $donation->decision_observations);
        $this->assertGreaterThan(0, Activity::where('subject_type', Donation::class)->where('subject_id', $donation->id)->count());
    }

    public function test_rejection_requires_justification(): void
    {
        $director = $this->createUserWithRole('super_admin');
        $donation = Donation::factory()->create();

        $this->actingAs($director)
            ->patch("/donations/{$donation->id}/decide", [
                'decision' => Donation::STATUS_RECHAZADA,
            ])
            ->assertSessionHasErrors('decision_observations');

        $this->assertSame(Donation::STATUS_RECIBIDA, $donation->fresh()->status);
    }

    public function test_director_can_reject_with_justification(): void
    {
        $director = $this->createUserWithRole('super_admin');
        $donation = Donation::factory()->create();

        $this->actingAs($director)
            ->patch("/donations/{$donation->id}/decide", [
                'decision' => Donation::STATUS_RECHAZADA,
                'decision_observations' => 'Material fuera del alcance institucional.',
            ])
            ->assertSessionHasNoErrors();

        $donation->refresh();

        $this->assertSame(Donation::STATUS_RECHAZADA, $donation->status);
        $this->assertSame('Material fuera del alcance institucional.', $donation->decision_observations);
    }

    public function test_a_donation_cannot_be_decided_twice(): void
    {
        $director = $this->createUserWithRole('super_admin');
        $donation = Donation::factory()->accepted()->create();

        $this->actingAs($director)
            ->patch("/donations/{$donation->id}/decide", [
                'decision' => Donation::STATUS_RECHAZADA,
                'decision_observations' => 'Intento de segunda decisión.',
            ])
            ->assertStatus(422);

        $this->assertSame(Donation::STATUS_ACEPTADA, $donation->fresh()->status);
    }

    public function test_monetary_donation_requires_amount_and_currency(): void
    {
        $bibliotecario = $this->createUserWithRole('admin');

        $this->actingAs($bibliotecario)
            ->post('/donations', $this->donationPayload([
                'donation_type' => Donation::TYPE_MONETARIA,
                'description' => 'Aporte en efectivo.',
            ]))
            ->assertSessionHasErrors(['amount', 'currency']);

        $this->assertDatabaseCount('donations', 0);
    }

    public function test_monetary_amount_must_be_positive_and_currency_valid(): void
    {
        $bibliotecario = $this->createUserWithRole('admin');

        $this->actingAs($bibliotecario)
            ->post('/donations', $this->donationPayload([
                'donation_type' => Donation::TYPE_MONETARIA,
                'amount' => 0,
                'currency' => 'PESOS',
            ]))
            ->assertSessionHasErrors(['amount', 'currency']);
    }

    public function test_monetary_donation_is_stored_with_amount_and_currency(): void
    {
        $bibliotecario = $this->createUserWithRole('admin');

        $this->actingAs($bibliotecario)
            ->post('/donations', $this->donationPayload([
                'donation_type' => Donation::TYPE_MONETARIA,
                'amount' => '1250.75',
                'currency' => Donation::CURRENCY_DOLARES,
            ]))
            ->assertSessionHasNoErrors();

        $donation = Donation::firstOrFail();

        $this->assertTrue($donation->isMonetary());
        $this->assertSame('1250.75', $donation->amount);
        $this->assertSame(Donation::CURRENCY_DOLARES, $donation->currency);
    }

    public function test_non_monetary_donation_discards_amount_and_currency(): void
    {
        $bibliotecario = $this->createUserWithRole('admin');

        $this->actingAs($bibliotecario)
            ->post('/donations', $this->donationPayload([
                'amount' => 100,
                'currency' => Donation::CURRENCY_BOLIVARES,
            ]))
            ->assertSessionHasNoErrors();

        $donation = Donation::firstOrFail();

        $this->assertNull($donation->amount);
        $this->assertNull($donation->currency);
    }
}
