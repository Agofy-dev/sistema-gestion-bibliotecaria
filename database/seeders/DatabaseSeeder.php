<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            PermisoSeeder::class,
            RolSeeder::class,
            RolPermisoSeeder::class,
            UsuarioSeeder::class,
            ReglaSancionSeeder::class,
        ]);

        if (app()->environment(['local', 'testing'])) {
            $this->call(CatalogoSeeder::class);
        }
    }
}
