<?php

declare(strict_types=1);

namespace Tests\Unit\Models;

use App\Models\Ejemplar;
use App\Models\Donation;
use App\Models\Donor;
use App\Models\Usuario;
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
            'monto' => 150.5,
            'recibida_en' => '2026-11-30 09:30:00',
        ]);

        $this->assertSame('150.50', $donation->monto);
        $this->assertInstanceOf(Carbon::class, $donation->recibida_en);
        $this->assertSame('2026-11-30 09:30:00', $donation->recibida_en->format('Y-m-d H:i:s'));
        $this->assertNull($donation->decidida_en);
        $this->assertNull($donation->decidido_por_id);
        $this->assertTrue($donation->isMonetary());
        $this->assertTrue($donation->isReceived());
        $this->assertTrue($donation->canBeDecided());
    }

    public function test_decided_state_casts_and_helpers(): void
    {
        $donation = Donation::factory()->accepted()->create([
            'decidida_en' => '2026-11-30 12:00:00',
        ]);

        $this->assertInstanceOf(Carbon::class, $donation->decidida_en);
        $this->assertTrue($donation->isAccepted());
        $this->assertFalse($donation->isRejected());
        $this->assertFalse($donation->canBeDecided());
        $this->assertNotNull($donation->decidido_por_id);
    }

    public function test_relations_resolve_donor_and_users(): void
    {
        $donor = Donor::factory()->create();
        $registered = Usuario::factory()->create();
        $decider = Usuario::factory()->create();

        $donation = Donation::factory()->create([
            'donante_id' => $donor->id,
            'registrado_por_id' => $registered->id,
            'decidido_por_id' => $decider->id,
            'estado' => Donation::STATUS_ACEPTADA,
            'decidida_en' => now(),
        ]);

        $this->assertTrue($donation->donor->is($donor));
        $this->assertTrue($donation->registeredBy->is($registered));
        $this->assertTrue($donation->decidedBy->is($decider));
        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Relations\HasMany::class, $donation->bookCopies());
    }

    public function test_scopes_filter_by_status_type_and_search(): void
    {
        $bibliografica = Donation::factory()->create([
            'tipo_donacion' => Donation::TYPE_BIBLIOGRAFICA,
            'descripcion' => 'Lote de novelas',
        ]);
        $monetaria = Donation::factory()->monetary()->accepted()->create([
            'descripcion' => 'Aporte para estanterías',
        ]);
        Donation::factory()->rejected()->create([
            'tipo_donacion' => Donation::TYPE_ARTICULOS,
            'descripcion' => 'Material de oficina',
        ]);

        $this->assertTrue(Donation::byStatus(Donation::STATUS_ACEPTADA)->get()->contains($monetaria));
        $this->assertFalse(Donation::byStatus(Donation::STATUS_ACEPTADA)->get()->contains($bibliografica));

        $this->assertTrue(Donation::byType(Donation::TYPE_MONETARIA)->get()->contains($monetaria));
        $this->assertFalse(Donation::byType(Donation::TYPE_MONETARIA)->get()->contains($bibliografica));

        $this->assertTrue(Donation::search('estanterías')->get()->contains($monetaria));
        $this->assertTrue(Donation::search($monetaria->donor->nombre)->get()->contains($monetaria));
        $this->assertFalse(Donation::search('estanterías')->get()->contains($bibliografica));
    }

    public function test_factory_states_produce_consistent_records(): void
    {
        $received = Donation::factory()->received()->create();
        $accepted = Donation::factory()->accepted()->create();
        $rejected = Donation::factory()->rejected()->create();
        $monetary = Donation::factory()->monetary()->create();

        $this->assertSame(Donation::STATUS_RECIBIDA, $received->estado);
        $this->assertNull($received->decidida_en);
        $this->assertSame(Donation::STATUS_ACEPTADA, $accepted->estado);
        $this->assertNotNull($accepted->decidida_en);
        $this->assertSame(Donation::STATUS_RECHAZADA, $rejected->estado);
        $this->assertNotNull($rejected->observaciones_decision);
        $this->assertTrue($monetary->isMonetary());
        $this->assertNotNull($monetary->monto);
        $this->assertNotNull($monetary->moneda);
    }

    public function test_schema_matches_the_donation_contract(): void
    {
        $this->assertTrue(Schema::hasColumns('donaciones', [
            'id',
            'donante_id',
            'registrado_por_id',
            'tipo_donacion',
            'recibida_en',
            'descripcion',
            'observaciones',
            'monto',
            'moneda',
            'estado',
            'decidido_por_id',
            'decidida_en',
            'observaciones_decision',
            'created_at',
            'updated_at',
        ]));

        $this->assertTrue(Schema::hasColumn('ejemplares', 'donacion_id'));
    }

    public function test_ejemplar_belongs_to_its_donation(): void
    {
        $donation = Donation::factory()->accepted()->create();
        $ejemplar = Ejemplar::factory()->desdeDonacion($donation)->create();

        $this->assertTrue($ejemplar->donacion->is($donation));
        $this->assertTrue($donation->bookCopies->contains($ejemplar));
    }
}
