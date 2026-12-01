<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Author;
use App\Models\Book;
use App\Models\BookCategory;
use App\Models\BookCollection;
use App\Models\BookCopy;
use App\Models\Donation;
use App\Models\Donor;
use App\Models\Incident;
use App\Models\Reading;
use App\Models\Rol;
use App\Models\Sanction;
use App\Models\SanctionRule;
use App\Models\Usuario;
use Database\Seeders\PermisoSeeder;
use Database\Seeders\RolPermisoSeeder;
use Database\Seeders\RolSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * F7-T4 · Smoke de las rutas GET principales con los tres roles.
 *
 * El criterio es que ninguna respuesta sea 5xx. Los 403/404 son esperados:
 * cada rol ve solo lo que le autoriza el RBAC. Las rutas usan el mismo fixture
 * para no sembrar datos distintos por rol.
 */
class SmokeRoutesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolSeeder::class);
        $this->seed(PermisoSeeder::class);
        $this->seed(RolPermisoSeeder::class);
    }

    /**
     * @return array<string, mixed>
     */
    private function fixture(): array
    {
        $author = Author::factory()->create();
        $category = BookCategory::factory()->create();
        $collection = BookCollection::factory()->create();

        $book = Book::factory()->create();
        $book->authors()->attach($author);
        $book->categories()->attach($category);
        $book->collections()->attach($collection);

        $copy = BookCopy::factory()->create(['libro_id' => $book->id]);
        $reader = Usuario::factory()->create(['rol_id' => Rol::porClave('lector')->id]);
        $reading = Reading::factory()->create([
            'lector_id' => $reader->id,
            'ejemplar_id' => $copy->id,
        ]);

        $donor = Donor::factory()->create();
        $donation = Donation::factory()->create(['donante_id' => $donor->id]);
        $incident = Incident::factory()->create(['lector_id' => $reader->id]);
        $rule = SanctionRule::factory()->create();
        $sanction = Sanction::factory()->create([
            'incidencia_id' => $incident->id,
            'regla_sancion_id' => $rule->id,
        ]);

        return compact(
            'author',
            'category',
            'collection',
            'book',
            'copy',
            'reader',
            'reading',
            'donor',
            'donation',
            'incident',
            'rule',
            'sanction'
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<int, array{0: string, 1: array<int, mixed>}>
     */
    private function routes(array $data): array
    {
        return [
            ['inicio', []],
            ['catalog.index', []],
            ['catalog.show', [$data['book']]],
            ['books.index', []],
            ['books.create', []],
            ['books.show', [$data['book']]],
            ['books.edit', [$data['book']]],
            ['authors.index', []],
            ['authors.create', []],
            ['authors.show', [$data['author']]],
            ['authors.edit', [$data['author']]],
            ['book-categories.index', []],
            ['book-categories.create', []],
            ['book-categories.show', [$data['category']]],
            ['book-categories.edit', [$data['category']]],
            ['book-collections.index', []],
            ['book-collections.create', []],
            ['book-collections.show', [$data['collection']]],
            ['book-collections.edit', [$data['collection']]],
            ['book-copies.index', []],
            ['book-copies.create', []],
            ['book-copies.show', [$data['copy']]],
            ['book-copies.edit', [$data['copy']]],
            ['donations.index', []],
            ['donations.create', []],
            ['donations.show', [$data['donation']]],
            ['donors.index', []],
            ['donors.create', []],
            ['donors.show', [$data['donor']]],
            ['donors.edit', [$data['donor']]],
            ['readings.index', []],
            ['readings.create', []],
            ['readings.show', [$data['reading']]],
            ['incidents.index', []],
            ['incidents.create', []],
            ['incidents.show', [$data['incident']]],
            ['sanction-rules.index', []],
            ['sanction-rules.create', []],
            ['sanction-rules.edit', [$data['rule']]],
            ['sanctions.index', []],
            ['sanctions.show', [$data['sanction']]],
            ['reports.index', []],
            ['history.index', []],
            ['usuarios.listar', []],
            ['usuarios.crear', []],
            ['usuarios.editar', [$data['reader']]],
            ['roles.listar', []],
            ['roles.editar', [Rol::porClave('lector')]],
            ['permisos.listar', []],
            ['readers.status', [$data['reader']]],
            ['my-status', []],
            ['perfil.editar', []],
        ];
    }

    public function test_no_route_returns_a_server_error_for_any_role(): void
    {
        $data = $this->fixture();

        foreach (['director', 'bibliotecario', 'lector'] as $roleKey) {
            $user = Usuario::factory()->create(['rol_id' => Rol::porClave($roleKey)->id]);

            foreach ($this->routes($data) as [$name, $parameters]) {
                $status = $this->actingAs($user)
                    ->get(route($name, $parameters))
                    ->getStatusCode();

                $this->assertLessThan(
                    500,
                    $status,
                    "La ruta {$name} devolvió {$status} para el rol {$roleKey}."
                );
            }
        }
    }
}
