<?php

namespace Tests\Feature\Auth;

use Database\Seeders\RoleSeeder;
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
        $this->seed(RoleSeeder::class);

        $response = $this->post('/register', [
            'name' => 'Test',
            'second_name' => 'User',
            'last_name' => 'Example',
            'second_last_name' => 'Name',
            'cedula' => 'V-12345678',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_registration_assigns_lector_role(): void
    {
        $this->seed(\Database\Seeders\RoleSeeder::class);

        $this->post('/register', [
            'name' => 'Lector',
            'second_name' => 'Nuevo',
            'last_name' => 'Registro',
            'second_last_name' => 'Prueba',
            'cedula' => 'V-87654321',
            'email' => 'lector.nuevo@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
        $this->assertDatabaseHas('usuarios', ['email' => 'lector.nuevo@example.com']);
        $user = \App\Models\User::where('email', 'lector.nuevo@example.com')->first();
        $this->assertEquals('lector', $user->role->nombre);
    }

    public function test_registration_rejects_duplicate_cedula(): void
    {
        $this->seed(\Database\Seeders\RoleSeeder::class);
        \App\Models\User::factory()->create(['cedula' => 'V-11111111']);

        $this->post('/register', [
            'name' => 'Otro',
            'second_name' => 'Nombre',
            'last_name' => 'Apellido',
            'second_last_name' => 'Segundo',
            'cedula' => 'V-11111111',
            'email' => 'otro@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertSessionHasErrors('cedula');

        $this->assertGuest();
    }

    public function test_registration_rejects_duplicate_email(): void
    {
        $this->seed(\Database\Seeders\RoleSeeder::class);
        \App\Models\User::factory()->create(['email' => 'duplicado@example.com']);

        $this->post('/register', [
            'name' => 'Otro',
            'second_name' => 'Nombre',
            'last_name' => 'Apellido',
            'second_last_name' => 'Segundo',
            'cedula' => 'V-22222222',
            'email' => 'duplicado@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_registration_rejects_short_password(): void
    {
        $this->seed(\Database\Seeders\RoleSeeder::class);

        $this->post('/register', [
            'name' => 'Corto',
            'second_name' => 'Nombre',
            'last_name' => 'Apellido',
            'second_last_name' => 'Segundo',
            'cedula' => 'V-33333333',
            'email' => 'corto@example.com',
            'password' => 'short',
            'password_confirmation' => 'short',
        ])->assertSessionHasErrors('password');

        $this->assertGuest();
    }

    public function test_registration_rejects_password_mismatch(): void
    {
        $this->seed(\Database\Seeders\RoleSeeder::class);

        $this->post('/register', [
            'name' => 'Distinto',
            'second_name' => 'Nombre',
            'last_name' => 'Apellido',
            'second_last_name' => 'Segundo',
            'cedula' => 'V-44444444',
            'email' => 'distinto@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password456',
        ])->assertSessionHasErrors('password');

        $this->assertGuest();
    }

}
