<?php

namespace Database\Seeders;

use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::firstOrCreate(['email' => env('ADMIN_EMAIL', 'admin@taskmanager.local')], [
            'name' => env('ADMIN_NAME', 'Task Manager Admin'),
            'username' => env('ADMIN_USERNAME', 'admin'),
            'password' => env('ADMIN_PASSWORD', 'TaskAdmin@2026!'),
            'role' => 'admin',
        ]);

        if (filter_var(env('SEED_DEMO_USERS', false), FILTER_VALIDATE_BOOL)) {
            foreach ([
                ['Aruna Demo', 'aruna.demo@taskmanager.local', 'aruna.demo', 'ArunaDemo@2026!'],
                ['Nikhil Demo', 'nikhil.demo@taskmanager.local', 'nikhil.demo', 'NikhilDemo@2026!'],
            ] as [$name, $email, $username, $password]) {
                User::firstOrCreate(['email' => $email], [
                    'name' => $name,
                    'username' => $username,
                    'password' => $password,
                    'role' => 'user',
                    'status' => 'inactive',
                ]);
            }
        }
    }
}
