<?php

namespace Database\Seeders;

use App\Models\Task;
use App\Models\User;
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
        $admin = User::factory()->create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => 'password',
            'is_admin' => true,
        ]);

        $user = User::factory()->create([
            'name' => 'Regular User',
            'email' => 'user@example.com',
            'password' => 'password',
            'is_admin' => false,
        ]);

        $otherUser = User::factory()->create([
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'password' => 'password',
            'is_admin' => false,
        ]);

        Task::create([
            'user_id' => $admin->id,
            'title' => 'Review system permissions',
            'description' => 'Audit admin gates and user roles.',
            'status' => 'in_progress',
            'due_date' => now()->addDays(2),
        ]);

        Task::create([
            'user_id' => $user->id,
            'title' => 'Complete tutorial assignment',
            'description' => 'Implement Remember Me and Gate authorization.',
            'status' => 'pending',
            'due_date' => now()->addDays(4),
        ]);

        Task::create([
            'user_id' => $otherUser->id,
            'title' => 'Prepare project presentation',
            'description' => 'Create slides for final demo.',
            'status' => 'completed',
            'due_date' => now()->addDays(1),
        ]);
    }
}
