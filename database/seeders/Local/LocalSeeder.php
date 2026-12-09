<?php

namespace Database\Seeders\Local;

use App\Models\User;
use Database\Seeders\SponsorCatalogSeeder;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;
use RuntimeException;

/**
 * Local testing data for every table. Never runs in production.
 *
 *   php artisan migrate:fresh --seeder="Database\Seeders\Local\LocalSeeder"
 *   php artisan db:seed --class="Database\Seeders\Local\LocalSeeder"
 *
 * Every J4U login uses the password "password" (see LocalUserSeeder).
 *
 * Table → seeder
 *   settings                         SettingSeeder (access code, report link, invoice issuer)
 *   users                            LocalUserSeeder (J4U logins + non-login doctors)
 *   items, packages, package_item    SponsorCatalogSeeder (the real catalog)
 *   sponsors                         SponsorSeeder
 *   pics                             PicSeeder
 *   sponsor_emails, sponsor_contacts CompanyDetailsSeeder (+ legal data, Google Drive link)
 *   sponsor_documents                SponsorDocumentSeeder (Letter of Agreement + other, private disk)
 *   deals, deal_items                DealSeeder (through CreateDealAction / FinalizeDealAction; IDR + USD)
 *   deal_number_sequences            filled by DealNumber while creating deals
 *   payment_terms                    PaymentTermSeeder (paid status + transfer proofs)
 *   material_deadlines               generated on finalization; MaterialDeadlineSeeder sets due dates / received
 *   deal_assets                      DealAssetSeeder (small files on the private disk)
 *   payment_terms (restructure/invoice) InvoiceSeeder (2 → 4 terms on a finalized deal, invoice numbers)
 *   notes                            NoteSeeder (deal sections + sponsors)
 *   activity_logs                    written by the actions and observers above, attributed to the admin
 *
 * Safe to re-run: existing rows are updated, never duplicated.
 */
class LocalSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            throw new RuntimeException('LocalSeeder seeds test data with the password "password" and must not run in production.');
        }

        $this->call([
            SettingSeeder::class,
            LocalUserSeeder::class,
            SponsorCatalogSeeder::class,
            SponsorSeeder::class,
            PicSeeder::class,
        ]);

        // The activity ledger records who made each change: attribute the
        // seeded deal history to the admin, as if they had entered it.
        Auth::setUser(User::where('email', LocalUserSeeder::ADMIN_EMAIL)->firstOrFail());

        try {
            $this->call([
                DealSeeder::class,
                PaymentTermSeeder::class,
                MaterialDeadlineSeeder::class,
                DealAssetSeeder::class,
                CompanyDetailsSeeder::class,
                SponsorDocumentSeeder::class,
                InvoiceSeeder::class,
                NoteSeeder::class,
            ]);
        } finally {
            Auth::forgetUser();
        }
    }
}
