<?php

declare(strict_types=1);

namespace Tests\Unit\Models;

use App\Models\Donation;
use App\Models\Donor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DonorTest extends TestCase
{
    use RefreshDatabase;

    public function test_type_catalogue_matches_the_domain(): void
    {
        $this->assertSame(
            ['PERSONA_NATURAL', 'PERSONA_JURIDICA'],
            array_keys(Donor::types())
        );
        $this->assertSame('Persona jurídica', Donor::types()[Donor::TYPE_PERSONA_JURIDICA]);
    }

    public function test_donor_has_many_donations(): void
    {
        $donor = Donor::factory()->create();

        Donation::factory()->count(2)->create(['donante_id' => $donor->id]);

        $this->assertCount(2, $donor->donations);
        $this->assertInstanceOf(Donation::class, $donor->donations->first());
    }

    public function test_scopes_filter_by_type_and_search_contact_data(): void
    {
        $natural = Donor::factory()->natural()->create([
            'nombre' => 'Ana Pérez',
            'correo' => 'ana@example.test',
        ]);
        $juridica = Donor::factory()->juridica()->create([
            'nombre' => 'Fundación Cultura',
            'telefono' => '0414-123-4567',
        ]);

        $this->assertTrue(Donor::byType(Donor::TYPE_PERSONA_JURIDICA)->get()->contains($juridica));
        $this->assertFalse(Donor::byType(Donor::TYPE_PERSONA_JURIDICA)->get()->contains($natural));

        $this->assertTrue(Donor::search('ana@example')->get()->contains($natural));
        $this->assertTrue(Donor::search('0414-123')->get()->contains($juridica));
        $this->assertFalse(Donor::search('0414-123')->get()->contains($natural));
    }

    public function test_soft_deleted_donor_stays_visible_from_its_donations(): void
    {
        $donor = Donor::factory()->create();
        $donation = Donation::factory()->create(['donante_id' => $donor->id]);

        $donor->delete();

        $this->assertSoftDeleted($donor);
        $this->assertTrue($donation->fresh()->donor->is($donor));
    }
}
