<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {

        User::create([
            'name' => 'Admin Unchiul',
            'email' => 'admin@mobilier.ro',
            'password' => Hash::make('parola123'), 
            'role' => 'admin',
            'phone' => '0712345678',
        ]);

        User::create([
            'name' => 'Client Test',
            'email' => 'client@test.ro',
            'password' => Hash::make('parola123'),
            'role' => 'client',
            'phone' => '0787654321',
        ]);
    }
}
