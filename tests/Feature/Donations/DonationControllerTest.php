<?php

declare(strict_types=1);

namespace Tests\Feature\Donations;

use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Donation;
use App\Models\Donor;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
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
            'rol_id' => Role::byKey($roleKey)->id,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function donationPayload(array $overrides = []): array
    {
        return array_merge([
            'donante_id' => Donor::factory()->create()->id,
            'tipo_donacion' => Donation::TYPE_BIBLIOGRAFICA,
            'recibida_en' => '2026-11-30',
            'descripcion' => 'Lote de libros donados.',
            'observaciones' => 'Entrega en la recepción.',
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

        $this->assertDatabaseCount('donaciones', 1);
        $this->assertSame(Donation::STATUS_RECIBIDA, $donation->fresh()->estado);
    }

    public function test_bibliotecario_can_register_a_donation_as_received(): void
    {
        $bibliotecario = $this->createUserWithRole('admin');
        $donor = Donor::factory()->create();

        $response = $this->actingAs($bibliotecario)
            ->post('/donations', $this->donationPayload(['donante_id' => $donor->id]));

        $response->assertSessionHasNoErrors()->assertRedirect();

        $donation = Donation::firstOrFail();

        $this->assertSame(Donation::STATUS_RECIBIDA, $donation->estado);
        $this->assertSame($bibliotecario->id, $donation->registrado_por_id);
        $this->assertSame($donor->id, $donation->donante_id);
        $this->assertNull($donation->decidido_por_id);
        $this->assertNull($donation->decidida_en);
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

        $this->assertSame(Donation::STATUS_RECIBIDA, $donation->fresh()->estado);
        $this->assertNull($donation->fresh()->decidida_en);
    }

    public function test_director_can_accept_a_donation(): void
    {
        $director = $this->createUserWithRole('super_admin');
        $donation = Donation::factory()->create();

        $response = $this->actingAs($director)
            ->patch("/donations/{$donation->id}/decide", [
                'decision' => Donation::STATUS_ACEPTADA,
                'observaciones_decision' => 'Cumple los criterios.',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('donations.show', $donation));

        $donation->refresh();

        $this->assertSame(Donation::STATUS_ACEPTADA, $donation->estado);
        $this->assertSame($director->id, $donation->decidido_por_id);
        $this->assertNotNull($donation->decidida_en);
        $this->assertSame('Cumple los criterios.', $donation->observaciones_decision);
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
            ->assertSessionHasErrors('observaciones_decision');

        $this->assertSame(Donation::STATUS_RECIBIDA, $donation->fresh()->estado);
    }

    public function test_director_can_reject_with_justification(): void
    {
        $director = $this->createUserWithRole('super_admin');
        $donation = Donation::factory()->create();

        $this->actingAs($director)
            ->patch("/donations/{$donation->id}/decide", [
                'decision' => Donation::STATUS_RECHAZADA,
                'observaciones_decision' => 'Material fuera del alcance institucional.',
            ])
            ->assertSessionHasNoErrors();

        $donation->refresh();

        $this->assertSame(Donation::STATUS_RECHAZADA, $donation->estado);
        $this->assertSame('Material fuera del alcance institucional.', $donation->observaciones_decision);
    }

    public function test_a_donation_cannot_be_decided_twice(): void
    {
        $director = $this->createUserWithRole('super_admin');
        $donation = Donation::factory()->accepted()->create();

        $this->actingAs($director)
            ->patch("/donations/{$donation->id}/decide", [
                'decision' => Donation::STATUS_RECHAZADA,
                'observaciones_decision' => 'Intento de segunda decisión.',
            ])
            ->assertStatus(422);

        $this->assertSame(Donation::STATUS_ACEPTADA, $donation->fresh()->estado);
    }

    public function test_the_donation_type_must_be_a_valid_domain_value(): void
    {
        $bibliotecario = $this->createUserWithRole('admin');

        $this->actingAs($bibliotecario)
            ->post('/donations', $this->donationPayload([
                'tipo_donacion' => 'ESPECIE',
            ]))
            ->assertSessionHasErrors('tipo_donacion');

        $this->assertDatabaseCount('donaciones', 0);
    }

    public function test_monetary_donation_requires_amount_and_currency(): void
    {
        $bibliotecario = $this->createUserWithRole('admin');

        $this->actingAs($bibliotecario)
            ->post('/donations', $this->donationPayload([
                'tipo_donacion' => Donation::TYPE_MONETARIA,
                'descripcion' => 'Aporte en efectivo.',
            ]))
            ->assertSessionHasErrors(['monto', 'moneda']);

        $this->assertDatabaseCount('donaciones', 0);
    }

    public function test_monetary_amount_must_be_positive_and_currency_valid(): void
    {
        $bibliotecario = $this->createUserWithRole('admin');

        $this->actingAs($bibliotecario)
            ->post('/donations', $this->donationPayload([
                'tipo_donacion' => Donation::TYPE_MONETARIA,
                'monto' => 0,
                'moneda' => 'PESOS',
            ]))
            ->assertSessionHasErrors(['monto', 'moneda']);
    }

    public function test_monetary_donation_is_stored_with_amount_and_currency(): void
    {
        $bibliotecario = $this->createUserWithRole('admin');

        $this->actingAs($bibliotecario)
            ->post('/donations', $this->donationPayload([
                'tipo_donacion' => Donation::TYPE_MONETARIA,
                'monto' => '1250.75',
                'moneda' => Donation::CURRENCY_DOLARES,
            ]))
            ->assertSessionHasNoErrors();

        $donation = Donation::firstOrFail();

        $this->assertTrue($donation->isMonetary());
        $this->assertSame('1250.75', $donation->monto);
        $this->assertSame(Donation::CURRENCY_DOLARES, $donation->moneda);
    }

    public function test_non_monetary_donation_discards_amount_and_currency(): void
    {
        $bibliotecario = $this->createUserWithRole('admin');

        $this->actingAs($bibliotecario)
            ->post('/donations', $this->donationPayload([
                'monto' => 100,
                'moneda' => Donation::CURRENCY_BOLIVARES,
            ]))
            ->assertSessionHasNoErrors();

        $donation = Donation::firstOrFail();

        $this->assertNull($donation->monto);
        $this->assertNull($donation->moneda);
    }

    public function test_bibliotecario_can_view_index_and_create_pages(): void
    {
        $bibliotecario = $this->createUserWithRole('admin');
        Donation::factory()->create();

        $this->actingAs($bibliotecario)
            ->get('/donations')
            ->assertOk()
            ->assertSee('Gestión de donaciones');

        $this->actingAs($bibliotecario)
            ->get('/donations/create')
            ->assertOk()
            ->assertSee('Registrar donación')
            ->assertSee('Monetaria');
    }

    public function test_lector_cannot_view_create_or_show_pages(): void
    {
        $lector = $this->createUserWithRole('lector');
        $donation = Donation::factory()->create();

        $this->actingAs($lector)->get('/donations/create')->assertForbidden();
        $this->actingAs($lector)->get("/donations/{$donation->id}")->assertForbidden();
    }

    public function test_director_can_view_the_decision_form_on_a_pending_donation(): void
    {
        $director = $this->createUserWithRole('super_admin');
        $donor = Donor::factory()->create(['nombre' => 'Donante Pendiente QA']);
        $donation = Donation::factory()->create(['donante_id' => $donor->id]);

        $this->actingAs($director)
            ->get("/donations/{$donation->id}")
            ->assertOk()
            ->assertSee('Donante Pendiente QA')
            ->assertSee('Registrar decisión')
            ->assertSee('Detalle de la donación');
    }

    public function test_bibliotecario_does_not_see_the_decision_form(): void
    {
        $bibliotecario = $this->createUserWithRole('admin');
        $donation = Donation::factory()->create();

        $this->actingAs($bibliotecario)
            ->get("/donations/{$donation->id}")
            ->assertOk()
            ->assertDontSee('Registrar decisión')
            ->assertSee('pendiente de la decisión del Director');
    }

    public function test_index_filters_by_status_type_and_search(): void
    {
        $bibliotecario = $this->createUserWithRole('admin');

        $pendingDonor = Donor::factory()->create(['nombre' => 'Donante Filtro Poesía']);
        $pending = Donation::factory()->create([
            'donante_id' => $pendingDonor->id,
            'tipo_donacion' => Donation::TYPE_BIBLIOGRAFICA,
            'descripcion' => 'Lote de poesía venezolana.',
        ]);

        $acceptedDonor = Donor::factory()->create(['nombre' => 'Donante Filtro Monetario']);
        $accepted = Donation::factory()->monetary()->accepted()->create([
            'donante_id' => $acceptedDonor->id,
            'descripcion' => 'Aporte para nuevas estanterías.',
        ]);

        $this->actingAs($bibliotecario)
            ->get('/donations?estado='.Donation::STATUS_RECIBIDA)
            ->assertOk()
            ->assertSee('Donante Filtro Poesía')
            ->assertDontSee('Donante Filtro Monetario');

        $this->actingAs($bibliotecario)
            ->get('/donations?tipo_donacion='.Donation::TYPE_MONETARIA)
            ->assertOk()
            ->assertSee('Donante Filtro Monetario')
            ->assertDontSee('Donante Filtro Poesía');

        $this->actingAs($bibliotecario)
            ->get('/donations?search='.urlencode('poesía'))
            ->assertOk()
            ->assertSee('Donante Filtro Poesía')
            ->assertDontSee('Donante Filtro Monetario');

        $this->actingAs($bibliotecario)
            ->get('/donations?search='.urlencode('Donante Filtro Monetario'))
            ->assertOk()
            ->assertSee('Donante Filtro Monetario')
            ->assertDontSee('Donante Filtro Poesía');

        $this->assertNotSame($pending->id, $accepted->id);
    }

    public function test_index_paginates_fifteen_records_per_page(): void
    {
        $bibliotecario = $this->createUserWithRole('admin');
        Donation::factory()->count(16)->create();

        $this->actingAs($bibliotecario)
            ->get('/donations')
            ->assertOk()
            ->assertViewHas('donations', function ($paginator): bool {
                return $paginator->perPage() === 15 && $paginator->total() === 16;
            });
    }

    public function test_linked_copy_is_visible_in_the_donation_detail(): void
    {
        $director = $this->createUserWithRole('super_admin');
        $donation = Donation::factory()->accepted()->create();
        $book = Book::factory()->create(['titulo' => 'Obra Donada Única']);
        BookCopy::factory()->fromDonation($donation)->create([
            'libro_id' => $book->id,
            'codigo_barras' => 'DON-0001',
        ]);

        $this->actingAs($director)
            ->get("/donations/{$donation->id}")
            ->assertOk()
            ->assertSee('Obra Donada Única')
            ->assertDontSee('Sin ejemplares vinculados');
    }

    public function test_donation_does_not_expose_edit_update_or_destroy_routes(): void
    {
        $this->assertFalse(Route::has('donations.edit'));
        $this->assertFalse(Route::has('donations.update'));
        $this->assertFalse(Route::has('donations.destroy'));
    }

    public function test_donor_must_exist_and_be_active(): void
    {
        $bibliotecario = $this->createUserWithRole('admin');
        $deletedDonor = Donor::factory()->create();
        $deletedDonor->delete();

        $this->actingAs($bibliotecario)
            ->post('/donations', $this->donationPayload(['donante_id' => 999999]))
            ->assertSessionHasErrors('donante_id');

        $this->actingAs($bibliotecario)
            ->post('/donations', $this->donationPayload(['donante_id' => $deletedDonor->id]))
            ->assertSessionHasErrors('donante_id');

        $this->assertDatabaseCount('donaciones', 0);
    }
}
