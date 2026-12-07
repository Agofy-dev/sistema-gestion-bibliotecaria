<?php

namespace Tests\Feature;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PerfilTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_pagina_de_perfil_se_muestra(): void
    {
        $usuario = Usuario::factory()->create();

        $response = $this
            ->actingAs($usuario)
            ->get('/perfil');

        $response->assertOk();
    }

    public function test_la_informacion_del_perfil_se_puede_actualizar(): void
    {
        $usuario = Usuario::factory()->create();

        $response = $this
            ->actingAs($usuario)
            ->patch('/perfil', [
                'primer_nombre' => 'Test Usuario',
                'segundo_nombre' => 'Middle',
                'primer_apellido' => 'Doe',
                'segundo_apellido' => 'Smith',
                'cedula' => '12345678',
                'telefono' => '0412-5555555',
                'email' => 'test@example.com',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/perfil');

        $usuario->refresh();

        $this->assertSame('Test Usuario', $usuario->primer_nombre);
        $this->assertSame('Doe', $usuario->primer_apellido);
        $this->assertSame('12345678', $usuario->cedula);
        $this->assertSame('0412-5555555', $usuario->telefono);
        $this->assertSame('test@example.com', $usuario->email);
        $this->assertNull($usuario->email_verified_at);
    }

    public function test_la_verificacion_del_correo_no_cambia_si_el_correo_no_cambia(): void
    {
        $usuario = Usuario::factory()->create();

        $response = $this
            ->actingAs($usuario)
            ->patch('/perfil', [
                'primer_nombre' => 'Test Usuario',
                'primer_apellido' => $usuario->primer_apellido,
                'cedula' => $usuario->cedula,
                'telefono' => $usuario->telefono,
                'email' => $usuario->email,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/perfil');

        $this->assertNotNull($usuario->refresh()->email_verified_at);
    }

    public function test_el_usuario_puede_eliminar_su_cuenta(): void
    {
        $usuario = Usuario::factory()->create();

        $response = $this
            ->actingAs($usuario)
            ->delete('/perfil', [
                'password' => 'password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/');

        $this->assertGuest();
        $this->assertSoftDeleted('usuarios', ['id' => $usuario->id]);
    }

    public function test_se_exige_la_contrasena_correcta_para_eliminar_la_cuenta(): void
    {
        $usuario = Usuario::factory()->create();

        $response = $this
            ->actingAs($usuario)
            ->from('/perfil')
            ->delete('/perfil', [
                'password' => 'wrong-password',
            ]);

        $response
            ->assertSessionHasErrorsIn('eliminacionUsuario', 'password')
            ->assertRedirect('/perfil');

        $this->assertNotNull($usuario->fresh());
    }
}
