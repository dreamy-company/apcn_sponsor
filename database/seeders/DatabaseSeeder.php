<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    /**
     * Production gets only the admin and the catalog (see ProductionSeeder).
     * Outside production the public settings and, when enabled, the demo
     * doctors and example deal are added on top.
     */
    public function run(): void
    {
        $this->call(ProductionSeeder::class);

        if (app()->environment('production')) {
            return;
        }

        // Keep existing values on re-seed so shared report links do not rotate.
        if (Setting::get('public_access_code') === null) {
            Setting::set('public_access_code', 'APCN2027');
        }

        if (Setting::get('report_public_token') === null) {
            Setting::set('report_public_token', Str::random(40));
        }

        if (config('admin.seed_demo_data')) {
            $this->call(DemoDataSeeder::class);
        }
    }
}
