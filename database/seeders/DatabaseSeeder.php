<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    /**
     * Production-safe seed: one administrator, the sponsorship catalog, and the
     * public report settings. Demo doctors and the example deal are only seeded
     * outside production (see DemoDataSeeder).
     */
    public function run(): void
    {
        $this->call(UserSeeder::class);

        $this->call(SponsorCatalogSeeder::class);

        // Keep existing values on re-seed so shared report links do not rotate.
        if (Setting::get('public_access_code') === null) {
            Setting::set('public_access_code', 'APCN2027');
        }

        if (Setting::get('report_public_token') === null) {
            Setting::set('report_public_token', Str::random(40));
        }

        if (! app()->environment('production') && config('admin.seed_demo_data')) {
            $this->call(DemoDataSeeder::class);
        }
    }
}
