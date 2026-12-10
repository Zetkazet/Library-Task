<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            ['name' => 'Demo User', 'email' => 'user@example.com', 'password' => 'password123'],
            ['name' => 'Admin User', 'email' => 'admin@example.com', 'password' => 'password123'],
            ['name' => 'Editor User', 'email' => 'editor@example.com', 'password' => 'password123'],
        ];

        foreach ($users as $user) {
            User::firstOrCreate(['email' => $user['email']], $user);
        }
    }
}
