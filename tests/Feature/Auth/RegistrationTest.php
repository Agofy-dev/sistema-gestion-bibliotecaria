<?php

namespace Tests\Feature\Auth;

use Database\Seeders\RolSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_new_users_can_register(): void
    {
        $this->seed(RolSeeder::class);

        $response = $this->post('/register', [
            'primer_nombre' => 'Test',
            'segundo_nombre' => 'Usuario',
            'primer_apellido' => 'Example',
            'segundo_apellido' => 'Name',
            'cedula' => 'V-12345678',
            'telefono' => '0414-1234567',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('inicio', absolute: false));

        $this->assertDatabaseHas('usuarios', [
            'email' => 'test@example.com',
            'telefono' => '0414-1234567',
        ]);
    }

    public function test_registration_assigns_lector_role(): void
    {
        $this->seed(\Database\Seeders\RolSeeder::class);

        $this->post('/register', [
            'primer_nombre' => 'Lector',
            'segundo_nombre' => 'Nuevo',
            'primer_apellido' => 'Registro',
            'segundo_apellido' => 'Prueba',
            'cedula' => 'V-87654321',
            'email' => 'lector.nuevo@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
        $this->assertDatabaseHas('usuarios', ['email' => 'lector.nuevo@example.com']);
        $usuario = \App\Models\Usuario::where('email', 'lector.nuevo@example.com')->first();
        $this->assertEquals('lector', $usuario->rol->nombre);
    }

    public function test_registration_rejects_duplicate_cedula(): void
    {
        $this->seed(\Database\Seeders\RolSeeder::class);
        \App\Models\Usuario::factory()->create(['cedula' => 'V-11111111']);

        $this->post('/register', [
            'primer_nombre' => 'Otro',
            'segundo_nombre' => 'Nombre',
            'primer_apellido' => 'Apellido',
            'segundo_apellido' => 'Segundo',
            'cedula' => 'V-11111111',
            'email' => 'otro@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertSessionHasErrors('cedula');

        $this->assertGuest();
    }

    public function test_registration_rejects_duplicate_email(): void
    {
        $this->seed(\Database\Seeders\RolSeeder::class);
        \App\Models\Usuario::factory()->create(['email' => 'duplicado@example.com']);

        $this->post('/register', [
            'primer_nombre' => 'Otro',
            'segundo_nombre' => 'Nombre',
            'primer_apellido' => 'Apellido',
            'segundo_apellido' => 'Segundo',
            'cedula' => 'V-22222222',
            'email' => 'duplicado@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_registration_rejects_short_password(): void
    {
        $this->seed(\Database\Seeders\RolSeeder::class);

        $this->post('/register', [
            'primer_nombre' => 'Corto',
            'segundo_nombre' => 'Nombre',
            'primer_apellido' => 'Apellido',
            'segundo_apellido' => 'Segundo',
            'cedula' => 'V-33333333',
            'email' => 'corto@example.com',
            'password' => 'short',
            'password_confirmation' => 'short',
        ])->assertSessionHasErrors('password');

        $this->assertGuest();
    }

    public function test_registration_rejects_password_mismatch(): void
    {
        $this->seed(\Database\Seeders\RolSeeder::class);

        $this->post('/register', [
            'primer_nombre' => 'Distinto',
            'segundo_nombre' => 'Nombre',
            'primer_apellido' => 'Apellido',
            'segundo_apellido' => 'Segundo',
            'cedula' => 'V-44444444',
            'email' => 'distinto@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password456',
        ])->assertSessionHasErrors('password');

        $this->assertGuest();
    }

}
