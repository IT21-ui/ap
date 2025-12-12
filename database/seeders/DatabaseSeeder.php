<?php

namespace Database\Seeders;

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
        // User::factory(10)->create();

        User::firstOrCreate(
            ['email' => 'user@admin.com'],
            [
                'password' => bcrypt('admin@123'),
                'email_verified_at' => now(),
                'first_name' => 'System',
                'last_name' => 'Administrator',
                'phone' => null,
                'department_id' => null,
                'section_id' => null,
                'year_level' => null,
                'role' => 'administrator',
                'status' => 'approved',
            ]
        );

        $this->call(TestDataSeeder::class);
    }
}
