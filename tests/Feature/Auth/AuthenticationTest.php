<?php

namespace Tests\Feature\Auth;

use App\Models\Usuario;
use Database\Seeders\RolSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
    }

    public function test_users_can_authenticate_using_the_login_screen(): void
    {
        $user = Usuario::factory()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('inicio', absolute: false));
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = Usuario::factory()->create();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    public function test_disabled_user_cannot_authenticate(): void
    {
        $user = Usuario::factory()->create(['estado' => 'DESHABILITADA']);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_active_user_can_authenticate_explicitly(): void
    {
        $user = Usuario::factory()->create(['estado' => 'ACTIVA']);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($user);
    }

    public function test_users_can_logout(): void
    {
        $user = Usuario::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/');
    }

    public function test_login_requires_email_and_password(): void
    {
        $this->post('/login', [])
            ->assertSessionHasErrors(['email', 'password']);

        $this->assertGuest();
    }

    public function test_login_rejects_malformed_email(): void
    {
        $this->post('/login', [
            'email' => 'no-es-un-email',
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_login_fails_for_unregistered_email(): void
    {
        $this->post('/login', [
            'email' => 'nadie@example.com',
            'password' => 'password',
        ]);

        $this->assertGuest();
    }

    public function test_login_se_bloquea_despues_de_cinco_intentos_fallidos(): void
    {
        $usuario = Usuario::factory()->create();

        for ($intento = 1; $intento <= 5; $intento++) {
            $respuesta = $this->post('/login', [
                'email' => $usuario->email,
                'password' => 'clave-incorrecta',
            ]);

            $respuesta->assertSessionHasErrors('email');
            $this->assertStringNotContainsString(
                'Demasiados intentos',
                (string) $respuesta->getSession()->get('errors')->first('email')
            );
        }

        $respuesta = $this->post('/login', [
            'email' => $usuario->email,
            'password' => 'clave-incorrecta',
        ]);

        $respuesta->assertSessionHasErrors('email');
        $this->assertStringContainsString(
            'Demasiados intentos de inicio de sesión',
            (string) $respuesta->getSession()->get('errors')->first('email')
        );
        $this->assertGuest();
    }

    public function test_un_login_exitoso_limpia_los_intentos_fallidos(): void
    {
        $usuario = Usuario::factory()->create();

        for ($intento = 1; $intento <= 4; $intento++) {
            $this->post('/login', [
                'email' => $usuario->email,
                'password' => 'clave-incorrecta',
            ])->assertSessionHasErrors('email');
        }

        $this->post('/login', [
            'email' => $usuario->email,
            'password' => 'password',
        ])->assertRedirect(route('inicio', absolute: false));

        $this->assertAuthenticated();
        Auth::guard('web')->logout();

        // Si el contador no se hubiera limpiado, el segundo fallo ya bloquearía.
        for ($intento = 1; $intento <= 5; $intento++) {
            $respuesta = $this->post('/login', [
                'email' => $usuario->email,
                'password' => 'clave-incorrecta',
            ]);

            $respuesta->assertSessionHasErrors('email');
            $this->assertStringNotContainsString(
                'Demasiados intentos',
                (string) $respuesta->getSession()->get('errors')->first('email')
            );
        }
    }

    public function test_el_bloqueo_de_login_no_afecta_registro_ni_recuperacion(): void
    {
        $this->seed(RolSeeder::class);
        $usuario = Usuario::factory()->create();

        for ($intento = 1; $intento <= 6; $intento++) {
            $this->post('/login', [
                'email' => $usuario->email,
                'password' => 'clave-incorrecta',
            ]);
        }

        Mail::fake();

        $this->post('/forgot-password', ['email' => $usuario->email])
            ->assertSessionHas('status');

        $this->post('/register', [
            'primer_nombre' => 'Nueva',
            'segundo_nombre' => 'Cuenta',
            'primer_apellido' => 'Lector',
            'segundo_apellido' => 'Prueba',
            'cedula' => 'V-76543210',
            'telefono' => '0414-7654321',
            'email' => 'nueva.cuenta@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertRedirect(route('inicio', absolute: false));

        $this->assertAuthenticated();
    }
}
