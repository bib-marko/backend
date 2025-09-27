<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Position;
use Illuminate\Support\Facades\Hash;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Create default positions
        foreach (['Project Manager','Frontend Developer','Backend Developer','QA Engineer','UI/UX Designer'] as $p) {
            Position::firstOrCreate(['label' => $p]);
        }

        // Get specific position IDs
        $projectManager = Position::where('label', 'Project Manager')->first();
        $backendDev = Position::where('label', 'Backend Developer')->first();

        // Admin account (Project Manager)
        User::create([
            'name' => 'Admin Account',
            'email' => 'admin@example.com',
            'password' => Hash::make('password'), // password = "password"
            'role' => 'admin',
            'position_id' => $projectManager->id, // ✅ assign Project Manager
        ]);

        // User account (Backend Developer)
        User::create([
            'name' => 'User Account',
            'email' => 'olivaresmark@example.com',
            'password' => Hash::make('password'), // password = "password"
            'role' => 'user',
            'position_id' => $backendDev->id, // ✅ assign Backend Developer
        ]);
    }
}
