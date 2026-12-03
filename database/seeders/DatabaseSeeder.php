<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed local development accounts (password: "password") and demo content.
     * Never in production: create real accounts with `php artisan engine:admin`
     * and, if wanted, demo content with `php artisan db:seed --class=EngineDemoSeeder --force`.
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->warn('Production: no demo accounts created. Use php artisan engine:admin <email>.');

            return;
        }

        User::factory()->admin()->create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
        ]);

        User::factory()->editor()->create([
            'name' => 'Editor',
            'email' => 'editor@example.com',
        ]);

        User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

        User::factory(25)->create();

        $this->call(EngineDemoSeeder::class);
    }
}
