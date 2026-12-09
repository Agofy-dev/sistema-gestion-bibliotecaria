<?php

namespace Tests\Feature;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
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

    public function test_el_usuario_puede_subir_su_foto_de_perfil(): void
    {
        Storage::fake('public');
        $usuario = Usuario::factory()->create();

        $response = $this
            ->actingAs($usuario)
            ->patch('/perfil/foto', [
                'foto' => UploadedFile::fake()->image('retrato.png', 200, 200),
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $usuario->refresh();

        $this->assertNotNull($usuario->foto);
        $this->assertStringStartsWith('fotos/', $usuario->foto);
        Storage::disk('public')->assertExists($usuario->foto);
    }

    public function test_la_foto_reemplazada_elimina_el_archivo_anterior(): void
    {
        Storage::fake('public');
        $usuario = Usuario::factory()->create();
        Storage::disk('public')->put('fotos/anterior.png', 'contenido');

        $usuario->foto = 'fotos/anterior.png';
        $usuario->save();

        $this->actingAs($usuario)
            ->patch('/perfil/foto', [
                'foto' => UploadedFile::fake()->image('nueva.png', 120, 120),
            ])
            ->assertSessionHasNoErrors();

        Storage::disk('public')->assertMissing('fotos/anterior.png');
        Storage::disk('public')->assertExists($usuario->refresh()->foto);
    }

    public function test_la_foto_se_rechaza_si_no_es_una_imagen_permitida(): void
    {
        Storage::fake('public');
        $usuario = Usuario::factory()->create();

        $response = $this
            ->actingAs($usuario)
            ->from('/perfil')
            ->patch('/perfil/foto', [
                'foto' => UploadedFile::fake()->create('documento.pdf', 100, 'application/pdf'),
            ]);

        $response
            ->assertSessionHasErrors('foto')
            ->assertRedirect('/perfil');

        $this->assertNull($usuario->fresh()->foto);
    }

    public function test_la_foto_se_rechaza_si_supera_los_dos_megabytes(): void
    {
        Storage::fake('public');
        $usuario = Usuario::factory()->create();

        $response = $this
            ->actingAs($usuario)
            ->from('/perfil')
            ->patch('/perfil/foto', [
                'foto' => UploadedFile::fake()->image('grande.jpg', 300, 300)->size(3000),
            ]);

        $response
            ->assertSessionHasErrors('foto')
            ->assertRedirect('/perfil');

        $this->assertNull($usuario->fresh()->foto);
    }

    public function test_el_usuario_puede_quitar_su_foto_de_perfil(): void
    {
        Storage::fake('public');
        $usuario = Usuario::factory()->create(['foto' => 'fotos/vieja.png']);
        Storage::disk('public')->put('fotos/vieja.png', 'contenido');

        $response = $this
            ->actingAs($usuario)
            ->delete('/perfil/foto');

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $this->assertNull($usuario->fresh()->foto);
        Storage::disk('public')->assertMissing('fotos/vieja.png');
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
