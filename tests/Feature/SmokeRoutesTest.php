<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Autor;
use App\Models\Libro;
use App\Models\CategoriaLibro;
use App\Models\ColeccionLibro;
use App\Models\Ejemplar;
use App\Models\Donacion;
use App\Models\Donante;
use App\Models\Incidencia;
use App\Models\Lectura;
use App\Models\Rol;
use App\Models\Sancion;
use App\Models\ReglaSancion;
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
        $autor = Autor::factory()->create();
        $categoria = CategoriaLibro::factory()->create();
        $coleccion = ColeccionLibro::factory()->create();

        $libro = Libro::factory()->create();
        $libro->autores()->attach($autor);
        $libro->categorias()->attach($categoria);
        $libro->colecciones()->attach($coleccion);

        $ejemplar = Ejemplar::factory()->create(['libro_id' => $libro->id]);
        $reader = Usuario::factory()->create(['rol_id' => Rol::porClave('lector')->id]);
        $reading = Lectura::factory()->create([
            'lector_id' => $reader->id,
            'ejemplar_id' => $ejemplar->id,
        ]);

        $donante = Donante::factory()->create();
        $donacion = Donacion::factory()->create(['donante_id' => $donante->id]);
        $incident = Incidencia::factory()->create(['lector_id' => $reader->id]);
        $rule = ReglaSancion::factory()->create();
        $sanction = Sancion::factory()->create([
            'incidencia_id' => $incident->id,
            'regla_sancion_id' => $rule->id,
        ]);

        return compact(
            'autor',
            'categoria',
            'coleccion',
            'libro',
            'ejemplar',
            'reader',
            'reading',
            'donante',
            'donacion',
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
            ['catalogo.listar', []],
            ['catalogo.mostrar', [$data['libro']]],
            ['libros.listar', []],
            ['libros.crear', []],
            ['libros.mostrar', [$data['libro']]],
            ['libros.editar', [$data['libro']]],
            ['autores.listar', []],
            ['autores.crear', []],
            ['autores.mostrar', [$data['autor']]],
            ['autores.editar', [$data['autor']]],
            ['categorias-libro.listar', []],
            ['categorias-libro.crear', []],
            ['categorias-libro.mostrar', [$data['categoria']]],
            ['categorias-libro.editar', [$data['categoria']]],
            ['colecciones-libro.listar', []],
            ['colecciones-libro.crear', []],
            ['colecciones-libro.mostrar', [$data['coleccion']]],
            ['colecciones-libro.editar', [$data['coleccion']]],
            ['ejemplares.listar', []],
            ['ejemplares.crear', []],
            ['ejemplares.mostrar', [$data['ejemplar']]],
            ['ejemplares.editar', [$data['ejemplar']]],
            ['donaciones.listar', []],
            ['donaciones.crear', []],
            ['donaciones.mostrar', [$data['donacion']]],
            ['donantes.listar', []],
            ['donantes.crear', []],
            ['donantes.mostrar', [$data['donante']]],
            ['donantes.editar', [$data['donante']]],
            ['lecturas.listar', []],
            ['lecturas.crear', []],
            ['lecturas.mostrar', [$data['reading']]],
            ['incidencias.listar', []],
            ['incidencias.crear', []],
            ['incidencias.mostrar', [$data['incident']]],
            ['reglas-sancion.listar', []],
            ['reglas-sancion.crear', []],
            ['reglas-sancion.editar', [$data['rule']]],
            ['sanciones.listar', []],
            ['sanciones.mostrar', [$data['sanction']]],
            ['reportes.listar', []],
            ['historial.listar', []],
            ['usuarios.listar', []],
            ['usuarios.crear', []],
            ['usuarios.editar', [$data['reader']]],
            ['roles.listar', []],
            ['roles.editar', [Rol::porClave('lector')]],
            ['permisos.listar', []],
            ['lectores.estado', [$data['reader']]],
            ['mi-estado', []],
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
