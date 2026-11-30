<?php

declare(strict_types=1);

namespace Tests\Unit\Models;

use App\Models\BookCopy;
use App\Models\Donation;
use App\Models\Donor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DonationTest extends TestCase
{
    use RefreshDatabase;

    public function test_domain_catalogues_are_exposed_with_spanish_labels(): void
    {
        $this->assertSame(
            ['BIBLIOGRAFICA', 'ARTICULOS', 'MONETARIA'],
            array_keys(Donation::types())
        );
        $this->assertSame(
            ['RECIBIDA', 'ACEPTADA', 'RECHAZADA'],
            array_keys(Donation::statuses())
        );
        $this->assertSame(
            ['BOLIVARES', 'DOLARES', 'EUROS'],
            array_keys(Donation::currencies())
        );
        $this->assertSame('Bibliográfica', Donation::types()[Donation::TYPE_BIBLIOGRAFICA]);
    }

    public function test_casts_amount_dates_and_nullable_decider(): void
    {
        $donation = Donation::factory()->monetary()->create([
            'amount' => 150.5,
            'received_at' => '2026-11-30 09:30:00',
        ]);

        $this->assertSame('150.50', $donation->amount);
        $this->assertInstanceOf(Carbon::class, $donation->received_at);
        $this->assertSame('2026-11-30 09:30:00', $donation->received_at->format('Y-m-d H:i:s'));
        $this->assertNull($donation->decided_at);
        $this->assertNull($donation->decided_by_user_id);
        $this->assertTrue($donation->isMonetary());
        $this->assertTrue($donation->isReceived());
        $this->assertTrue($donation->canBeDecided());
    }

    public function test_decided_state_casts_and_helpers(): void
    {
        $donation = Donation::factory()->accepted()->create([
            'decided_at' => '2026-11-30 12:00:00',
        ]);

        $this->assertInstanceOf(Carbon::class, $donation->decided_at);
        $this->assertTrue($donation->isAccepted());
        $this->assertFalse($donation->isRejected());
        $this->assertFalse($donation->canBeDecided());
        $this->assertNotNull($donation->decided_by_user_id);
    }

    public function test_relations_resolve_donor_and_users(): void
    {
        $donor = Donor::factory()->create();
        $registered = User::factory()->create();
        $decider = User::factory()->create();

        $donation = Donation::factory()->create([
            'donor_id' => $donor->id,
            'registered_by_user_id' => $registered->id,
            'decided_by_user_id' => $decider->id,
            'status' => Donation::STATUS_ACEPTADA,
            'decided_at' => now(),
        ]);

        $this->assertTrue($donation->donor->is($donor));
        $this->assertTrue($donation->registeredBy->is($registered));
        $this->assertTrue($donation->decidedBy->is($decider));
        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Relations\HasMany::class, $donation->bookCopies());
    }

    public function test_scopes_filter_by_status_type_and_search(): void
    {
        $bibliografica = Donation::factory()->create([
            'donation_type' => Donation::TYPE_BIBLIOGRAFICA,
            'description' => 'Lote de novelas',
        ]);
        $monetaria = Donation::factory()->monetary()->accepted()->create([
            'description' => 'Aporte para estanterías',
        ]);
        Donation::factory()->rejected()->create([
            'donation_type' => Donation::TYPE_ARTICULOS,
            'description' => 'Material de oficina',
        ]);

        $this->assertTrue(Donation::byStatus(Donation::STATUS_ACEPTADA)->get()->contains($monetaria));
        $this->assertFalse(Donation::byStatus(Donation::STATUS_ACEPTADA)->get()->contains($bibliografica));

        $this->assertTrue(Donation::byType(Donation::TYPE_MONETARIA)->get()->contains($monetaria));
        $this->assertFalse(Donation::byType(Donation::TYPE_MONETARIA)->get()->contains($bibliografica));

        $this->assertTrue(Donation::search('estanterías')->get()->contains($monetaria));
        $this->assertTrue(Donation::search($monetaria->donor->name)->get()->contains($monetaria));
        $this->assertFalse(Donation::search('estanterías')->get()->contains($bibliografica));
    }

    public function test_factory_states_produce_consistent_records(): void
    {
        $received = Donation::factory()->received()->create();
        $accepted = Donation::factory()->accepted()->create();
        $rejected = Donation::factory()->rejected()->create();
        $monetary = Donation::factory()->monetary()->create();

        $this->assertSame(Donation::STATUS_RECIBIDA, $received->status);
        $this->assertNull($received->decided_at);
        $this->assertSame(Donation::STATUS_ACEPTADA, $accepted->status);
        $this->assertNotNull($accepted->decided_at);
        $this->assertSame(Donation::STATUS_RECHAZADA, $rejected->status);
        $this->assertNotNull($rejected->decision_observations);
        $this->assertTrue($monetary->isMonetary());
        $this->assertNotNull($monetary->amount);
        $this->assertNotNull($monetary->currency);
    }

    public function test_schema_matches_the_donation_contract(): void
    {
        $this->assertTrue(Schema::hasColumns('donations', [
            'id',
            'donor_id',
            'registered_by_user_id',
            'donation_type',
            'received_at',
            'description',
            'observations',
            'amount',
            'currency',
            'status',
            'decided_by_user_id',
            'decided_at',
            'decision_observations',
            'created_at',
            'updated_at',
        ]));

        $this->assertTrue(Schema::hasColumn('book_copies', 'donation_id'));
    }

    public function test_book_copy_belongs_to_its_donation(): void
    {
        $donation = Donation::factory()->accepted()->create();
        $copy = BookCopy::factory()->fromDonation($donation)->create();

        $this->assertTrue($copy->donation->is($donation));
        $this->assertTrue($donation->bookCopies->contains($copy));
    }
}
