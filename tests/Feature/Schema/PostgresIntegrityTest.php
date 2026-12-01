<?php

declare(strict_types=1);

namespace Tests\Feature\Schema;

use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Donation;
use App\Models\Donor;
use App\Models\Incident;
use App\Models\Inspection;
use App\Models\Reading;
use App\Models\Role;
use App\Models\Sanction;
use App\Models\SanctionRule;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * F7-T3 · Los 11 dominios y las acciones referenciales se validan en la base.
 *
 * @group pgsql
 */
class PostgresIntegrityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('Los CHECK y las FK estrictas solo se prueban en PostgreSQL.');
        }
    }

    private function assertSqlState(string $expected, callable $callback): void
    {
        try {
            $callback();
            $this->fail("Se esperaba SQLSTATE {$expected}, pero la operación fue aceptada.");
        } catch (QueryException $exception) {
            $this->assertSame(
                $expected,
                $exception->errorInfo[0] ?? null,
                $exception->getMessage()
            );
        }
    }

    public function test_roles_name_rejects_unknown_values(): void
    {
        $this->assertSqlState('23514', function (): void {
            DB::table('roles')->insert(['name' => 'invitado']);
        });
    }

    public function test_users_status_rejects_unknown_values(): void
    {
        $user = User::factory()->create();

        $this->assertSqlState('23514', function () use ($user): void {
            DB::table('users')->where('id', $user->id)->update(['status' => 'PENDIENTE']);
        });
    }

    public function test_book_copies_operational_status_rejects_unknown_values(): void
    {
        $copy = BookCopy::factory()->create();

        $this->assertSqlState('23514', function () use ($copy): void {
            DB::table('book_copies')->where('id', $copy->id)->update(['operational_status' => 'EXTRAVIADO']);
        });
    }

    public function test_donations_type_rejects_unknown_values(): void
    {
        $donation = Donation::factory()->create();

        $this->assertSqlState('23514', function () use ($donation): void {
            DB::table('donations')->where('id', $donation->id)->update(['donation_type' => 'ESPECIE']);
        });
    }

    public function test_donations_status_rejects_unknown_values(): void
    {
        $donation = Donation::factory()->create();

        $this->assertSqlState('23514', function () use ($donation): void {
            DB::table('donations')->where('id', $donation->id)->update(['status' => 'REVISION']);
        });
    }

    public function test_donations_currency_rejects_unknown_values(): void
    {
        $donation = Donation::factory()->create();

        $this->assertSqlState('23514', function () use ($donation): void {
            DB::table('donations')->where('id', $donation->id)->update(['currency' => 'PESOS']);
        });
    }

    public function test_monetary_donations_require_amount(): void
    {
        $donation = Donation::factory()->create();

        $this->assertSqlState('23514', function () use ($donation): void {
            DB::table('donations')->where('id', $donation->id)->update([
                'donation_type' => Donation::TYPE_MONETARIA,
                'amount' => null,
                'currency' => Donation::CURRENCY_BOLIVARES,
            ]);
        });
    }

    public function test_monetary_donations_require_currency(): void
    {
        $donation = Donation::factory()->create();

        $this->assertSqlState('23514', function () use ($donation): void {
            DB::table('donations')->where('id', $donation->id)->update([
                'donation_type' => Donation::TYPE_MONETARIA,
                'amount' => 100,
                'currency' => null,
            ]);
        });
    }

    public function test_non_monetary_donations_reject_amount_and_currency(): void
    {
        $donation = Donation::factory()->create();

        $this->assertSqlState('23514', function () use ($donation): void {
            DB::table('donations')->where('id', $donation->id)->update(['amount' => 100]);
        });
    }

    public function test_inspections_result_rejects_unknown_values(): void
    {
        $inspection = Inspection::factory()->create();

        $this->assertSqlState('23514', function () use ($inspection): void {
            DB::table('inspections')->where('id', $inspection->id)->update(['result' => 'REGULAR']);
        });
    }

    public function test_incidents_status_rejects_unknown_values(): void
    {
        $incident = Incident::factory()->create();

        $this->assertSqlState('23514', function () use ($incident): void {
            DB::table('incidents')->where('id', $incident->id)->update(['status' => 'ARCHIVADA']);
        });
    }

    public function test_sanction_rules_severity_rejects_unknown_values(): void
    {
        $rule = SanctionRule::factory()->create();

        $this->assertSqlState('23514', function () use ($rule): void {
            DB::table('sanction_rules')->where('id', $rule->id)->update(['severity' => 'BAJX']);
        });
    }

    public function test_sanction_rules_measure_type_rejects_unknown_values(): void
    {
        $rule = SanctionRule::factory()->create();

        $this->assertSqlState('23514', function () use ($rule): void {
            DB::table('sanction_rules')->where('id', $rule->id)->update(['measure_type' => 'EXPULSION']);
        });
    }

    public function test_sanction_rules_duration_only_exists_for_temporary_suspension(): void
    {
        $rule = SanctionRule::factory()->create();

        $this->assertSqlState('23514', function () use ($rule): void {
            DB::table('sanction_rules')->where('id', $rule->id)->update(['duration_days' => 10]);
        });
    }

    public function test_sanctions_status_rejects_unknown_values(): void
    {
        $sanction = Sanction::factory()->create();

        $this->assertSqlState('23514', function () use ($sanction): void {
            DB::table('sanctions')->where('id', $sanction->id)->update(['status' => 'ARCHIVADA']);
        });
    }

    public function test_sanctions_expiration_only_exists_for_temporary_suspension(): void
    {
        $sanction = Sanction::factory()->create();

        $this->assertSqlState('23514', function () use ($sanction): void {
            DB::table('sanctions')->where('id', $sanction->id)->update(['expires_at' => now()->addDays(10)]);
        });
    }

    public function test_closed_sanctions_require_closure_metadata(): void
    {
        $sanction = Sanction::factory()->create();

        $this->assertSqlState('23514', function () use ($sanction): void {
            DB::table('sanctions')->where('id', $sanction->id)->update(['status' => Sanction::STATUS_CUMPLIDA]);
        });
    }

    public function test_a_sanction_needs_a_unique_incident(): void
    {
        $sanction = Sanction::factory()->create();

        $this->assertSqlState('23505', function () use ($sanction): void {
            Sanction::factory()
                ->forIncident(Incident::query()->findOrFail($sanction->incident_id))
                ->create();
        });
    }

    public function test_reading_history_prevents_deletion(): void
    {
        $reading = Reading::factory()->create();
        Inspection::factory()->create(['reading_id' => $reading->id]);

        $this->assertSqlState('23503', function () use ($reading): void {
            DB::table('readings')->where('id', $reading->id)->delete();
        });
    }

    public function test_a_book_with_copies_cannot_be_deleted(): void
    {
        $copy = BookCopy::factory()->create();
        $book = Book::query()->findOrFail($copy->book_id);

        $this->assertSqlState('23503', function () use ($book): void {
            DB::table('books')->where('id', $book->id)->delete();
        });
    }

    public function test_a_role_with_users_cannot_be_deleted(): void
    {
        $user = User::factory()->create();
        $role = Role::query()->findOrFail($user->role_id);

        $this->assertSqlState('23503', function () use ($role): void {
            DB::table('roles')->where('id', $role->id)->delete();
        });
    }

    public function test_a_donor_with_donations_cannot_be_deleted(): void
    {
        $donation = Donation::factory()->create();
        $donor = Donor::query()->findOrFail($donation->donor_id);

        $this->assertSqlState('23503', function () use ($donor): void {
            DB::table('donors')->where('id', $donor->id)->delete();
        });
    }
}
