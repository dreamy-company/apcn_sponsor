<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Production seed: only the single J4U administrator and the sponsorship
 * catalog (items + packages, APCN2027 Sponsorship Packages V3022). No settings,
 * doctors, sponsors, deals or any other demo data.
 *
 *   php artisan db:seed --class=ProductionSeeder --force
 *
 * Idempotent and safe on a live database: the admin password is only set on
 * first creation (or when ADMIN_PASSWORD is set) and the catalog is updated in
 * place.
 *
 * Without settings the public pages stay locked until J4U sets the access code
 * on the Doctors page; the report token is created on the first Dashboard visit.
 */
class ProductionSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            SponsorCatalogSeeder::class,
        ]);
    }
}
