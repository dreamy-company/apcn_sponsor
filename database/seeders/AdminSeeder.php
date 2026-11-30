<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Dedicated seeder for the J4U administrator account only.
 *
 * Seeds the single admin user with password `password123` without running
 * catalog, settings, or demo data seeders:
 *   php artisan migrate:fresh --seed --seeder=AdminSeeder
 */
class AdminSeeder extends Seeder
{
    public function run(): void
    {
        config(['admin.password' => 'password123']);

        $this->call(UserSeeder::class);
    }
}
