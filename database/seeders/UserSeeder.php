<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => env('ADMIN_EMAIL', 'angelgabrielocquefigueroa123@gmail.com')],
            [
                'name' => env('ADMIN_NAME', 'Admin'),
                'second_name' => '',
                'last_name' => '',
                'second_last_name' => '',
                'cedula' => env('ADMIN_CEDULA', '00000000'),
                'telefono' => env('ADMIN_TELEFONO', '0000-0000000'),
                'password' => env('ADMIN_PASSWORD', env('ADMIN_INITIAL_PASSWORD', 'password')) ?: 'password',
                'role_id' => Role::byKey('super_admin')?->id,
            ]
        );
    }
}
