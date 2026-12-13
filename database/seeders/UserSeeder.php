<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@hostingstore.test'],
            [
                'name' => 'Administrador',
                'password' => 'password',
                'role' => UserRole::Admin->value,
                'email_verified_at' => now(),
                'country' => 'PE',
            ],
        );

        User::updateOrCreate(
            ['email' => 'cliente@hostingstore.test'],
            [
                'name' => 'Cliente Demo',
                'password' => 'password',
                'role' => UserRole::Client->value,
                'email_verified_at' => now(),
                'phone' => '999888777',
                'company' => 'Demo Comercial SAC',
                'document_type' => 'ruc',
                'document_number' => '20123456789',
                'address' => 'Av. Demo 123',
                'city' => 'Lima',
                'country' => 'PE',
            ],
        );
    }
}
