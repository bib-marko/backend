<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Position;
use Illuminate\Support\Facades\Hash;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {

        foreach (['Project Manager','Frontend Developer','Backend Developer','QA Engineer','UI/UX Designer'] as $p) {
            Position::firstOrCreate(['name' => $p]);
        }

        // Admin account
        User::create([
            'name' => 'Admin Account',
            'email' => 'admin@example.com',
            'password' => Hash::make('password'), // password = "password"
            'role' => 'admin',
        ]);

        // User account
        User::create([
            'name' => 'User Account',
            'email' => 'olivaresmark@example.com',
            'password' => Hash::make('password'), // password = "password"
            'role' => 'user',
        ]);
    }
}
